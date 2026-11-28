<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Booking\BookingService;
use App\Modules\Finance\OutboxRelay;
use App\Modules\Shared\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UnifiedStorageTest extends TestCase
{
    public function test_all_modules_share_one_database_and_keep_separate_journals(): void
    {
        $this->assertSame('single-database', config('database.topology'));
        foreach (['ops', 'mysql', 'finance'] as $node) {
            $this->assertSame('airline_test', DB::connection($node)->getDatabaseName());
            Audit::record('merge.test', 'example', null, 'done', null, $node);
            $this->assertSame(1, DB::connection($node)->table('audit_logs')->count());
        }
        foreach (['audit_logs', 'ops_audit_logs', 'finance_audit_logs'] as $table) {
            $this->assertTrue(Schema::hasTable($table));
            $this->assertSame(1, DB::table($table)->count());
        }
    }

    public function test_payment_delivery_and_replay_preserve_tickets_and_money(): void
    {
        $user = User::factory()->create();
        $service = app(BookingService::class);
        $booking = $service->hold($user->id, 1, 'unified-payment');
        $service->pay($booking->id, $user->id, 'approve');
        $this->assertSame(0, app(OutboxRelay::class)->drain());
        $this->assertSame('CONFIRMED', DB::table('bookings')->where('id', $booking->id)->value('status'));
        $this->assertSame(1, DB::table('payments')->count());
        $this->assertSame(1, DB::table('ledger_entries')->count());
        $this->assertSame(1, DB::table('tickets')->count());
        $this->assertSame(1, DB::table('finance_inbox')->count());
        $this->assertSame(1, DB::table('inbox')->count());
        DB::table('outbox')->update(['delivered_at' => null]);
        DB::table('finance_outbox')->update(['delivered_at' => null]);
        $this->assertSame(0, app(OutboxRelay::class)->drain());
        $this->assertSame(1, DB::table('payments')->count());
        $this->assertSame(1, DB::table('ledger_entries')->count());
        $this->assertSame(1, DB::table('tickets')->count());
    }

    public function test_module_rollback_keeps_previously_committed_delivery_semantics(): void
    {
        try {
            DB::connection('ops')->transaction(function () {
                Audit::record('merge.rolled-back', 'example', null, 'done', null, 'ops');
                DB::connection('finance')->transaction(fn () => Audit::record('merge.committed', 'example', null, 'done', null, 'finance'));
                throw new \RuntimeException('Rollback only the source module');
            });
        } catch (\RuntimeException $error) {
            $this->assertSame('Rollback only the source module', $error->getMessage());
        }
        $this->assertSame(0, DB::table('ops_audit_logs')->count());
        $this->assertSame(1, DB::table('finance_audit_logs')->count());
    }
}
