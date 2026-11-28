<?php

namespace Tests\Scope;

use App\Models\User;
use App\Modules\Booking\BookingService;
use App\Support\AirportStatusAuthority;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LocalPerformanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['ops', 'mysql', 'finance'] as $node) {
            if (DB::connection($node)->getDatabaseName() !== 'airline_core_acceptance_20261113') {
                throw new \RuntimeException('Disposable acceptance database required');
            }
            DB::connection($node)->beginTransaction();
        }
    }

    protected function tearDown(): void
    {
        foreach (['ops', 'mysql', 'finance'] as $node) {
            while (DB::connection($node)->transactionLevel()) {
                DB::connection($node)->rollBack();
            }
        }
        parent::tearDown();
    }

    public function test_expiry_keeps_inventory_locks_future_holds_paid_bookings_and_idempotent_audit(): void
    {
        $user = User::where('role', 'passenger')->firstOrFail();
        $flight = DB::connection('ops')->table('flights')->where('status', 'SCHEDULED')->where('departure', '>', now()->addHours(2))->first();
        $service = app(BookingService::class);
        $expired = $service->hold($user->id, $flight->id, (string) Str::uuid());
        $future = $service->hold($user->id, $flight->id, (string) Str::uuid());
        $paid = $service->hold($user->id, $flight->id, (string) Str::uuid());
        DB::table('bookings')->where('id', $expired->id)->update(['expires_at' => now()->subMinute()]);
        DB::table('bookings')->where('id', $paid->id)->update(['status' => 'CONFIRMED', 'expires_at' => now()->subMinute()]);
        $frozen = (string) Str::uuid();
        DB::table('inventory')->where('flight_id', $flight->id)->update(['frozen_change_id' => $frozen]);
        DB::enableQueryLog();
        $service->expire();
        $this->assertTrue(collect(DB::getQueryLog())->contains(fn ($q) => str_contains($q['query'], 'for update')));
        $this->assertSame('EXPIRED', DB::table('bookings')->where('id', $expired->id)->value('status'));
        $this->assertSame('HELD', DB::table('bookings')->where('id', $future->id)->value('status'));
        $this->assertSame('CONFIRMED', DB::table('bookings')->where('id', $paid->id)->value('status'));
        $this->assertSame($frozen, DB::table('inventory')->where('flight_id', $flight->id)->value('frozen_change_id'));
        DB::flushQueryLog();
        $service->expire();
        $this->assertCount(1, DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame(1, DB::table('audit_logs')->where('object_id', $expired->id)->where('action', 'booking.expired')->count());
    }

    public function test_airport_list_permissions_refresh_after_assignment_and_revocation(): void
    {
        $user = User::factory()->create(['role' => 'data_admin', 'email_verified_at' => now(), 'must_change_password' => false]);
        $path = '/workspace/catalog?flow=airports&q=HAN';
        $this->actingAs($user)->get($path)->assertOk()->assertDontSee('edit_status=1#airport-operation', false);
        AirportStatusAuthority::assign($user, 'airport_director', 'HAN', 'Kiểm tra quyền theo từng request');
        $this->get($path)->assertOk()->assertSee('edit_status=1#airport-operation', false);
        AirportStatusAuthority::assign($user, 'airport_director', 'HAN', 'Thu hồi quyền giữa hai request', false);
        $this->get($path)->assertOk()->assertDontSee('edit_status=1#airport-operation', false);
        $this->postJson('/workspace/catalog/airports/HAN/status', ['operational_status' => 'HIGH', 'note' => 'Không được phép cập nhật', 'confirmed' => true])->assertForbidden();
    }
}
