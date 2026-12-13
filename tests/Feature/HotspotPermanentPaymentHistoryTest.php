<?php

namespace Tests\Feature;

use App\Http\Controllers\HotspotPermanentUserController;
use App\Models\HotspotPermanentPayment;
use App\Models\HotspotPermanentUser;
use App\Models\NetworkRouter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HotspotPermanentPaymentHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_loads_each_users_payments_newest_first(): void
    {
        $this->insertRouter();

        $first = $this->createUser('First Customer', 'AA:AA:AA:AA:AA:AA');
        $second = $this->createUser('Second Customer', 'BB:BB:BB:BB:BB:BB');

        $this->createPayment($first, 'OLD-1', '2026-12-01 08:00:00');
        $this->createPayment($first, 'NEW-1', '2026-12-02 08:00:00');
        $this->createPayment($second, 'SECOND-1', '2026-12-03 08:00:00');

        $view = app(HotspotPermanentUserController::class)->index();
        $users = $view->getData()['users']->keyBy('id');

        $this->assertTrue($users[$first->id]->relationLoaded('payments'));
        $this->assertSame(['NEW-1', 'OLD-1'], $users[$first->id]->payments->pluck('reference')->all());
        $this->assertSame(['SECOND-1'], $users[$second->id]->payments->pluck('reference')->all());
    }

    private function createUser(string $name, string $mac): HotspotPermanentUser
    {
        return HotspotPermanentUser::create([
            'network_router_id' => 999,
            'name' => $name,
            'mac_address' => $mac,
            'user_type' => 'daily_customer',
            'daily_rate' => 500,
            'enabled' => true,
        ]);
    }

    private function createPayment(
        HotspotPermanentUser $user,
        string $reference,
        string $paidAt
    ): HotspotPermanentPayment {
        return HotspotPermanentPayment::create([
            'hotspot_permanent_user_id' => $user->id,
            'method' => 'office',
            'reference' => $reference,
            'amount' => 500,
            'allocated_amount' => 500,
            'credit_amount' => 0,
            'paid_at' => $paidAt,
        ]);
    }

    private function insertRouter(): void
    {
        DB::table('network_routers')->insert([
            'id' => 999,
            'name' => 'Test Router',
            'host' => '192.0.2.1',
            'api_port' => 8728,
            'username' => 'test',
            'password' => 'encrypted-test-value',
            'use_ssl' => false,
            'enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
