<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\StaffDashboard;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StaffDashboardTest extends TestCase
{
    public function test_overview_uses_local_day_published_flights_and_airport_scope(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-14 10:00:00', 'Asia/Ho_Chi_Minh'));
        try {
            $ops = DB::connection('ops');
            $ops->table('flights')->update(['published_at' => null]);
            foreach ([
                ['start', 'HAN', '2026-11-13 17:00:00', 'ARRIVED', true],
                ['next', 'HAN', '2026-11-14 04:00:00', 'BOARDING', true],
                ['late', 'HAN', '2026-11-14 05:00:00', 'DELAYED', true],
                ['end', 'HAN', '2026-11-14 16:59:59', 'SCHEDULED', true],
                ['outside', 'HAN', '2026-11-14 17:00:00', 'DELAYED', true],
                ['previous', 'HAN', '2026-11-13 16:59:59', 'DELAYED', true],
                ['draft', 'HAN', '2026-11-14 06:00:00', 'SCHEDULED', false],
                ['other', 'SGN', '2026-11-14 06:00:00', 'DELAYED', true],
            ] as [$number, $origin, $departure, $status, $published]) {
                $ops->table('flights')->insert([
                    'number' => 'TEST-'.$number, 'origin' => $origin, 'destination' => 'DAD',
                    'departure' => $departure, 'arrival' => Carbon::parse($departure, 'UTC')->addHours(2),
                    'status' => $status, 'published_at' => $published ? '2026-11-01 00:00:00' : null,
                    'aircraft_id' => 1, 'gate' => 'A2',
                ]);
            }
            $user = User::factory()->create(['role' => 'operations', 'airport_code' => 'HAN']);
            $data = app(StaffDashboard::class)->data($user);
            $this->assertSame([4, 1, 1, 1], array_column($data['metrics'], 'value'));
            $this->assertSame(4, array_sum(array_column($data['volume'], 'count')));
            $this->assertSame(1, $data['volume'][0]['count']);
            $this->assertSame(1, $data['volume'][5]['count']);
            $this->assertSame(['TEST-next', 'TEST-late', 'TEST-end'], $data['upcoming']->pluck('number')->all());
            $this->actingAs($user)->get('/staff')->assertOk()
                ->assertSee('Nhịp khai thác trong ngày')->assertSee('TEST-next')
                ->assertDontSee('TEST-other')->assertDontSee('Danh sách tài khoản');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_admin_gets_overview_and_account_management_stays_on_its_own_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/staff')->assertOk()
            ->assertSee('Bảng điều khiển tổng quan')->assertSee('Cần xử lý')
            ->assertSee('Kế hoạch lịch bay')->assertSee('href="/admin/users"', false)
            ->assertDontSee('Danh sách tài khoản')->assertViewMissing('users');
        $this->get('/admin/users')->assertOk()->assertSee('Danh sách tài khoản');
    }

    public function test_catalog_role_does_not_receive_operational_flight_data(): void
    {
        $user = User::factory()->create(['role' => 'data_admin']);
        $this->actingAs($user)->get('/staff')->assertOk()
            ->assertViewHas('canViewOperations', false)
            ->assertViewHas('upcoming', fn ($rows) => $rows->isEmpty())
            ->assertSee('Tổng hợp nghiệp vụ')->assertDontSee('Nhịp khai thác trong ngày');
    }
}
