<?php

namespace App\Http\Controllers\Bagambakamo;

use App\Http\Controllers\Controller;
use App\Models\Bagambakamo\Event;
use App\Models\Bagambakamo\Expense;
use App\Models\Bagambakamo\Member;
use App\Services\Bagambakamo\ExpenditureGroups;
use App\Models\Bagambakamo\PendingTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PendingTransactionController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CREATE EVENT FROM PENDING M-KOBA TRANSACTION
    |--------------------------------------------------------------------------
    |
    | Existing individual events continue to work. Group events assign a
    | separate debt to every member who belonged to the group on the event
    | date. The M-Koba recipient is recorded separately from beneficiaries.
    |
    */

    public function storeEvent(
        Request $request,
        PendingTransaction $pendingTransaction
    ) {
        $scope = $request->input('beneficiary_scope', 'individual');

        $validated = $request->validate([
            'beneficiary_scope' => [
                'sometimes',
                'required',
                Rule::in(['individual', 'group']),
            ],
            'member_id' => [
                Rule::requiredIf($scope === 'individual'),
                'nullable',
                'integer',
                Rule::exists('bagambakamo_members', 'id'),
            ],
            'type' => [
                'required',
                Rule::in(['msiba', 'sherehe']),
            ],
            'description' => [
                'nullable',
                'string',
                'max:255',
            ],
            'contribution_per_member' => [
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],
            // Accepted for compatibility with existing and new dashboard
            // forms. The actual amount and date come from the M-Koba record.
            'event_amount' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'decimal:0,2',
            ],
            'event_date' => [
                'sometimes',
                'required',
                'date',
            ],
            'recipient_member_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('bagambakamo_members', 'id'),
            ],
            'balance_source' => [
                'sometimes',
                'required',
                Rule::in(['event']),
            ],
        ]);

        DB::transaction(function () use (
            $pendingTransaction,
            $validated,
            $scope
        ) {
            /*
            | Lock the M-Koba transaction to prevent repeated processing.
            */
            $pending = PendingTransaction::query()
                ->lockForUpdate()
                ->findOrFail($pendingTransaction->id);

            if ($pending->status !== 'pending') {
                abort(422, 'This transaction has already been processed.');
            }

            if (! $pending->transaction_date) {
                throw ValidationException::withMessages([
                    'event_date' => 'M-Koba transaction date is missing.',
                ]);
            }

            $eventDate = \Carbon\Carbon::parse(
                $pending->transaction_date
            )->toDateString();

            /*
            | Snapshot eligible members for a group event, rather than using
            | the current membership count when calculating historical debts.
            */
            $groupMemberIds = collect();

            if ($scope === 'group') {
                $groupMemberIds = Member::query()
                    ->where(function ($query) use ($eventDate) {
                        $query->whereNull('join_date')
                            ->orWhereDate('join_date', '<=', $eventDate);
                    })
                    ->orderBy('id')
                    ->pluck('id');

                if ($groupMemberIds->isEmpty()) {
                    throw ValidationException::withMessages([
                        'beneficiary_scope' => 'No members were eligible on the event date.',
                    ]);
                }
            }

            /*
            | The withdrawal is already represented by this pending M-Koba
            | transaction. Create one direct event, not an extra expense.
            | Use the original recorded amount/date, never the hidden inputs.
            */
            $event = Event::create([
                'member_id' => $scope === 'individual'
                    ? $validated['member_id']
                    : null,
                'type' => $validated['type'],
                'description' => $validated['description'] ?? null,
                'amount' => $pending->amount,
                'contribution_per_member' => $validated['contribution_per_member'],
                'event_date' => $eventDate,
                'beneficiary_scope' => $scope,
                'balance_source' => 'event',
                'recipient_member_id' => $pending->member_id,
            ]);

            if ($scope === 'group') {
                $timestamp = now();

                $debts = $groupMemberIds->map(
                    fn ($memberId) => [
                        'event_id' => $event->id,
                        'member_id' => $memberId,
                        'amount' => $validated['contribution_per_member'],
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]
                )->all();

                DB::table('bagambakamo_event_member_debts')
                    ->insert($debts);
            }

            /*
            | Mark the original pending transaction as processed only after
            | the event (and any group debts) have been saved successfully.
            */
            $pending->update([
                'status' => 'processed',
                'classification' => 'event',
                'processed_record_id' => $event->id,
                'processed_at' => now(),
            ]);
        });

        return redirect()
            ->route('bagambakamo.dashboard')
            ->with(
                'success',
                $scope === 'group'
                    ? 'Transaction recorded as a group event and member debts assigned successfully.'
                    : 'Transaction recorded as an event successfully.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | RECORD EXPENDITURE FROM A PENDING SMS
    |--------------------------------------------------------------------------
    | The real SMS always creates exactly one Expense, which is linked to one
    | expenditure group (date + equivalent category). An existing group will
    | not create a second contribution charge, even when new SMS arrive later.
    */

    public function storeExpense(
        Request $request,
        PendingTransaction $pendingTransaction,
        ExpenditureGroups $groups
    ) {
        $validated = $request->validate([
            'category' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'expected_amount' => ['nullable', 'numeric', 'gt:0', 'decimal:0,2'],
            'contribution_per_member' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
        ]);

        $group = DB::transaction(function () use ($pendingTransaction, $validated, $groups) {
            $pending = PendingTransaction::query()
                ->lockForUpdate()->findOrFail($pendingTransaction->id);

            if ($pending->status !== 'pending') {
                abort(422, 'This transaction has already been processed.');
            }
            if (! $pending->member_id || ! $pending->transaction_date) {
                abort(422, 'Money recipient or transaction date could not be identified.');
            }

            $date = \Carbon\Carbon::parse($pending->transaction_date)->toDateString();
            $expense = Expense::create([
                'member_id' => $pending->member_id,
                'category' => trim($validated['category']),
                'description' => $validated['description'] ?? null,
                'amount' => $pending->amount,
                'expense_date' => $date,
                'reference' => $pending->reference,
                'notes' => $validated['notes'] ?? null,
            ]);

            // Group obligations are charged once, when a new group is created.
            $group = $groups->attachExpense(
                $expense,
                $validated['category'],
                array_key_exists('expected_amount', $validated)
                    ? (float) $validated['expected_amount'] : null,
                array_key_exists('contribution_per_member', $validated)
                    ? (float) $validated['contribution_per_member'] : null
            );

            $pending->update([
                'status' => 'processed',
                'classification' => 'expense',
                'processed_record_id' => $expense->id,
                'processed_at' => now(),
            ]);

            return $group;
        }, 3);

        $actual = $group->expenses()->sum('amount');
        $remaining = (float) $group->expected_amount - (float) $actual;
        $state = $remaining > 0 ? 'Remaining: TSH '.number_format($remaining, 2)
            : ($remaining < 0 ? 'Exceeded by TSH '.number_format(abs($remaining), 2) : 'Completed');

        return redirect()->route('bagambakamo.dashboard')
            ->with('success', 'M-Koba expenditure saved under '.$group->category.'. '.$state.'.');
    }
}
