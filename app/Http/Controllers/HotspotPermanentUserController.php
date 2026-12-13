<?php

namespace App\Http\Controllers;

use App\Models\HotspotPermanentUser;
use App\Models\NetworkRouter;
use App\Services\HotspotPermanentPaymentService;
use App\Services\HotspotPermanentReminderService;
use App\Services\HotspotPermanentBindingService;
use App\Services\HotspotPermanentUsageService;
use App\Services\HotspotPhoneService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class HotspotPermanentUserController extends Controller
{
    public function index(): View
    {
        $today = now('Africa/Dar_es_Salaam')->toDateString();
        $users = HotspotPermanentUser::with('router')
            ->with(['usages' => fn ($query) => $query->whereDate('usage_date', $today)])
            ->with('payments')
            ->withSum([
                'charges as outstanding_balance' => fn ($query) => $query
                    ->whereIn('status', ['unpaid', 'partial'])
            ], 'amount')
            ->withSum([
                'charges as outstanding_paid' => fn ($query) => $query
                    ->whereIn('status', ['unpaid', 'partial'])
            ], 'paid_amount')
            ->orderByDesc('enabled')
            ->orderBy('name')
            ->get();

        $routers = NetworkRouter::where('enabled', true)->orderBy('name')->get();

        return view('network.permanent-users.index', compact('users', 'routers', 'today'));
    }

    public function store(
        Request $request,
        HotspotPhoneService $phones,
        HotspotPermanentBindingService $bindings
    ): RedirectResponse {
        $data = $request->validate([
            'network_router_id' => ['required', 'exists:network_routers,id'],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'required_if:user_type,daily_customer'],
            'mac_address' => [
                'required',
                'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/',
                Rule::unique('hotspot_permanent_users')->where(
                    fn ($query) => $query->where('network_router_id', $request->network_router_id)
                ),
            ],
            'user_type' => ['required', Rule::in(['staff', 'daily_customer'])],
            'daily_rate' => ['required_if:user_type,daily_customer', 'nullable', 'numeric', 'min:0'],
        ]);

        $data['mac_address'] = strtoupper($data['mac_address']);
        $data['normalized_phone'] = $phones->normalize($data['phone'] ?? null);

        if (
            $data['normalized_phone']
            && HotspotPermanentUser::where(
                'normalized_phone',
                $data['normalized_phone']
            )->exists()
        ) {
            throw ValidationException::withMessages([
                'phone' => 'Namba hii tayari imesajiliwa kwa permanent user mwingine.',
            ]);
        }

        $data['daily_rate'] = $data['user_type'] === 'daily_customer'
            ? ($data['daily_rate'] ?? 500)
            : 0;
        $data['usage_threshold_bytes'] = 1048576;
        $data['enabled'] = true;

        $router = NetworkRouter::whereKey($data['network_router_id'])
            ->where('enabled', true)
            ->first();

        if (! $router) {
            throw ValidationException::withMessages([
                'network_router_id' => 'Router hii haipo au imezimwa.',
            ]);
        }

        try {
            $bindings->ensureBypassed(
                $router,
                $data['mac_address'],
                $data['name'],
                $data['user_type']
            );
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'mac_address' => 'Imeshindikana kuweka IP Binding kwenye MikroTik. '
                    . 'Permanent user hajahifadhiwa; hakikisha router inapatikana kisha ujaribu tena.',
            ]);
        }

        HotspotPermanentUser::create($data);

        return back()->with(
            'success',
            'Permanent hotspot user added and MikroTik bypass binding configured successfully.'
        );
    }

    public function toggle(
        HotspotPermanentUser $hotspotPermanentUser,
        HotspotPermanentBindingService $bindings
    ): RedirectResponse {
        $router = $hotspotPermanentUser->router;

        if (! $router || ! $router->enabled) {
            return back()->with(
                'error',
                'Router ya permanent user haipo au imezimwa; hakuna mabadiliko yaliyofanywa.'
            );
        }

        try {
            if ($hotspotPermanentUser->enabled) {
                $bindings->removeBypassAndDisconnect(
                    $router,
                    $hotspotPermanentUser->mac_address
                );

                $hotspotPermanentUser->update([
                    'enabled' => false,
                    'is_online' => false,
                ]);

                return back()->with(
                    'success',
                    'Permanent user deactivated and MikroTik bypass removed. Usage and payment history retained.'
                );
            }

            $bindings->ensureBypassed(
                $router,
                $hotspotPermanentUser->mac_address,
                $hotspotPermanentUser->name,
                $hotspotPermanentUser->user_type
            );

            $hotspotPermanentUser->update([
                'enabled' => true,
                'is_online' => false,
            ]);

            return back()->with(
                'success',
                'Permanent user reactivated and MikroTik bypass restored.'
            );
        } catch (Throwable $e) {
            report($e);

            return back()->with(
                'error',
                'MikroTik haijakamilisha mabadiliko. Status ya permanent user haijabadilishwa; jaribu tena.'
            );
        }
    }

    public function changeDevice(
        Request $request,
        HotspotPermanentUser $hotspotPermanentUser,
        HotspotPermanentBindingService $bindings
    ): RedirectResponse {
        $data = $request->validate([
            'mac_address' => [
                'required',
                'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/',
                Rule::unique('hotspot_permanent_users', 'mac_address')
                    ->where(fn ($query) => $query->where(
                        'network_router_id',
                        $hotspotPermanentUser->network_router_id
                    ))
                    ->ignore($hotspotPermanentUser->id),
            ],
        ]);

        $router = $hotspotPermanentUser->router;

        if (! $router || ! $router->enabled) {
            return back()->with(
                'error',
                'Router ya permanent user haipo au imezimwa; MAC haijabadilishwa.'
            );
        }

        $oldMacAddress = strtoupper($hotspotPermanentUser->mac_address);
        $newMacAddress = strtoupper($data['mac_address']);

        try {
            $bindings->replaceDevice(
                $router,
                $oldMacAddress,
                $newMacAddress,
                $hotspotPermanentUser->name,
                $hotspotPermanentUser->user_type
            );

            $hotspotPermanentUser->update([
                'mac_address' => $newMacAddress,
                'enabled' => true,
                'is_online' => false,
                'last_ip' => null,
                'last_seen_at' => null,
            ]);
        } catch (Throwable $e) {
            report($e);

            return back()->with(
                'error',
                'MikroTik haijakamilisha kubadili device. MAC na taarifa za permanent user hazijabadilishwa.'
            );
        }

        return back()->with(
            'success',
            'Device ya ' . $hotspotPermanentUser->name . ' imebadilishwa. MAC ya zamani imeondolewa na MAC mpya imewezeshwa.'
        );
    }

    public function payment(
        Request $request,
        HotspotPermanentUser $hotspotPermanentUser,
        HotspotPermanentPaymentService $payments
    ): RedirectResponse {
        abort_unless($hotspotPermanentUser->user_type === 'daily_customer', 422);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
        ]);

        $payments->recordOfficePayment(
            $hotspotPermanentUser,
            (float) $data['amount'],
            $request->user()?->id
        );

        return back()->with('success', 'Office payment recorded successfully.');
    }

    public function sendDebtReminder(
        HotspotPermanentUser $hotspotPermanentUser,
        HotspotPermanentReminderService $reminders
    ): RedirectResponse {
        abort_unless($hotspotPermanentUser->user_type === 'daily_customer', 422);

        $queued = $reminders->queueManualDebtReminder($hotspotPermanentUser);

        if (! $queued) {
            return back()->with(
                'error',
                'SMS haikutumwa. Hakikisha mteja ana deni, ana namba ya simu, yuko active, na hajatumwa SMS nyingine leo.'
            );
        }

        return back()->with(
            'success',
            'Debt SMS imewekwa kwenye foleni kwenda kwa ' . $hotspotPermanentUser->name . '.'
        );
    }

    public function sync(HotspotPermanentUsageService $service): RedirectResponse
    {
        $result = $service->syncAll();

        return back()->with(
            $result['errors'] > 0 ? 'error' : 'success',
            'Permanent sync: online ' . $result['online']
            . ', charges created ' . $result['charges_created']
            . ', errors ' . $result['errors'] . '.'
        );
    }
}
