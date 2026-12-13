<?php

namespace Tests\Feature;

use App\Jobs\SendHotspotPermanentReminderJob;
use App\Models\HotspotPermanentCharge;
use App\Models\HotspotPermanentReminder;
use App\Models\HotspotPermanentUser;
use App\Services\HotspotPermanentReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class HotspotPermanentManualDebtSmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_debt_sms_is_queued_only_after_manual_request_and_once_per_day(): void
    {
        Queue::fake();
        $this->insertRouter();

        $user = HotspotPermanentUser::create([
            'network_router_id' => 999,
            'name' => 'Daily Customer',
            'phone' => '0712345678',
            'normalized_phone' => '255712345678',
            'mac_address' => 'AA:BB:CC:DD:EE:FF',
            'user_type' => 'daily_customer',
            'daily_rate' => 500,
            'enabled' => true,
        ]);

        HotspotPermanentCharge::create([
            'hotspot_permanent_user_id' => $user->id,
            'charge_date' => now('Africa/Dar_es_Salaam')->subDay()->toDateString(),
            'amount' => 1000,
            'paid_amount' => 200,
            'status' => 'partial',
        ]);

        Queue::assertNothingPushed();

        $service = app(HotspotPermanentReminderService::class);

        $this->assertTrue($service->queueManualDebtReminder($user));
        $this->assertFalse($service->queueManualDebtReminder($user));

        $reminder = HotspotPermanentReminder::sole();

        $this->assertSame('manual', $reminder->reminder_type);
        $this->assertSame('pending', $reminder->status);
        $this->assertStringContainsString('siku 1', $reminder->message);
        $this->assertStringContainsString('TZS 800', $reminder->message);

        Queue::assertPushed(
            SendHotspotPermanentReminderJob::class,
            fn (SendHotspotPermanentReminderJob $job) => $job->reminderId === $reminder->id
        );
        Queue::assertPushed(SendHotspotPermanentReminderJob::class, 1);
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
