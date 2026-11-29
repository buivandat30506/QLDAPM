<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 07/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Tổng hợp dữ liệu KPI, trạng thái và khối lượng khai thác theo người dùng.
 */

namespace App\Support;

use App\Models\User;
use App\Modules\Shared\Access;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StaffDashboard
{
    // Tổng hợp KPI, khối lượng và dữ liệu dashboard theo phạm vi người dùng.
    public function data(User $u): array
    {
        $tiles = [];
        foreach ([
            ['/workspace/catalog?flow=airports', 'Quản lý sân bay', 'Hồ sơ sân bay, trạng thái và cơ sở hạ tầng.', ['data_admin']],
            ['/workspace/catalog?flow=routes', 'Đường bay', 'Danh mục đường bay và các thay đổi chờ duyệt.', ['data_admin']],
            ['/workspace/planning', 'Đường bay và lịch bay', 'Kế hoạch định kỳ, phát sinh, kiểm tra và công bố lịch.', ['data_admin', 'operations', 'ops_manager']],
            ['/workspace/operations/flights', 'Điều hành chuyến bay', 'Theo dõi khai thác, cập nhật trạng thái và nhật ký.', ['operations', 'ops_manager']],
            ['/workspace/disruptions', 'Điều chỉnh chuyến bay', 'Đề nghị, kiểm tra và phê duyệt thay đổi khai thác.', ['operations', 'ops_manager']],
            ['/plan', 'Đặt chuyến đi', 'Tìm chuyến và thực hiện đặt chỗ.', Access::ROLES],
        ] as [$url, $title, $description, $roles]) {
            if (Access::allows($u, ...$roles)) {
                $tiles[] = compact('url', 'title', 'description') + ['allowed' => true];
            }
        }
        $ops = DB::connection('ops');
        if (Access::allows($u, 'crew_scheduler')) {
            $tiles[] = ['url' => '/workspace/planning/crew-assignments', 'title' => 'Tổ bay cho lịch chuyến', 'description' => 'Phân công phục vụ công bố lịch M02.', 'allowed' => true];
        }
        if (Access::allows($u, 'ground_agent')) {
            $tiles[] = ['url' => '/workspace/operations/ground-tasks', 'title' => 'Nhiệm vụ phục vụ chuyến bay', 'description' => 'Hoàn tất các điều kiện mặt đất cho điều hành M03.', 'allowed' => true];
        }
        if (Access::allows($u, 'finance')) {
            $tiles[] = ['url' => '/staff/payments', 'title' => 'Thanh toán đặt chuyến', 'description' => 'Đối chiếu chuyển khoản trước khi xuất vé.', 'allowed' => true];
        }
        $flights = $ops->table('flights');
        $airports = $ops->table('airports');
        $routes = $ops->table('routes');
        $plans = $ops->table('flight_seasons');
        if (in_array($u->role, Access::SCOPED, true)) {
            $flights->where('origin', $u->airport_code);
            $airports->where('code', $u->airport_code);
            $routes->where('origin', $u->airport_code);
            $plans->whereIn('route_id', (clone $routes)->select('id'));
        }
        $kpis = $kpiLinks = [];
        $add = function (string $label, int $count, string $url) use (&$kpis, &$kpiLinks) {
            $kpis[$label] = $count;
            $kpiLinks[$label] = $url;
        };
        if (Access::allows($u, 'data_admin')) {
            $add('Sân bay', (clone $airports)->count(), '/workspace/catalog?flow=airports');
            $add('Đường bay', (clone $routes)->count(), '/workspace/catalog?flow=routes');
            $add('Sân bay chờ duyệt', $ops->table('master_changes')->where('entity', 'airports')->where('status', 'PENDING')->count(), '/workspace/catalog?flow=airports');
            $add('Hạ tầng chờ duyệt', $ops->table('master_changes')->whereIn('entity', ['airport_resources', 'airport_infrastructure'])->where('status', 'PENDING')->count(), '/workspace/catalog?flow=infrastructure');
            $add('Đường bay chờ duyệt', $ops->table('master_changes')->where('entity', 'routes')->where('status', 'PENDING')->count(), '/workspace/catalog?flow=routes');
        }
        if (Access::allows($u, 'data_admin', 'operations', 'ops_manager')) {
            $add('Kế hoạch lịch bay', (clone $plans)->count(), '/workspace/planning?tab=seasons');
            $add('Lịch chờ duyệt', (clone $flights)->where('status', 'PENDING')->count(), '/workspace/planning?tab=review');
        }
        if (Access::allows($u, 'operations', 'ops_manager')) {
            $day = Carbon::now('Asia/Ho_Chi_Minh')->startOfDay()->utc();
            $add('Chuyến đã công bố trong ngày', (clone $flights)->whereNotNull('published_at')->where('departure', '>=', $day)->where('departure', '<', $day->copy()->addDay())->count(), '/workspace/operations/flights');
            $add('Chuyến đang khai thác', (clone $flights)->whereIn('status', ['BOARDING', 'GATE_CLOSED', 'DEPARTED'])->count(), '/workspace/operations/flights');
            $add('Chuyến chậm', (clone $flights)->where('status', 'DELAYED')->count(), '/workspace/operations/flights');
            $add('Phương án chờ duyệt', $ops->table('flight_changes')->whereIn('flight_id', (clone $flights)->select('id'))->where('status', 'PENDING')->count(), '/workspace/recovery');
        }

        $updatedAt = Carbon::now('Asia/Ho_Chi_Minh');
        $canViewOperations = Access::allows($u, 'operations', 'ops_manager');
        $statusCounts = collect();
        $upcoming = collect();
        $volume = [];
        $metrics = [];
        $queue = [];
        foreach ($kpis as $label => $count) {
            if (str_contains($label, 'chờ duyệt')) {
                $queue[] = ['label' => $label, 'count' => $count, 'url' => $kpiLinks[$label]];
            }
        }
        if ($canViewOperations) {
            $start = $updatedAt->copy()->startOfDay()->utc();
            $end = $start->copy()->addDay();
            $today = (clone $flights)->whereNotNull('published_at')
                ->where('departure', '>=', $start)->where('departure', '<', $end);
            $statusCounts = (clone $today)->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')->pluck('total', 'status');
            $total = (int) $statusCounts->sum();
            $active = (int) $statusCounts->only(['BOARDING', 'GATE_CLOSED', 'DEPARTED'])->sum();
            $completed = (int) $statusCounts->get('ARRIVED', 0);
            $delayed = (int) $statusCounts->get('DELAYED', 0);
            $cancelled = (int) $statusCounts->get('CANCELLED', 0);
            $url = '/workspace/operations/flights';
            $metrics = [
                ['label' => 'Chuyến bay hôm nay', 'value' => $total, 'note' => 'Đã công bố · theo giờ khởi hành', 'tone' => 'blue', 'url' => $url],
                ['label' => 'Đang khai thác', 'value' => $active, 'note' => 'Đón khách, đóng cửa hoặc đã khởi hành', 'tone' => 'teal', 'url' => $url],
                ['label' => 'Đã hoàn thành', 'value' => $completed, 'note' => 'Chuyến bay đã hạ cánh', 'tone' => 'green', 'url' => $url],
                ['label' => 'Chuyến cần chú ý', 'value' => $delayed + $cancelled, 'note' => $delayed.' chậm chuyến · '.$cancelled.' đã hủy', 'tone' => 'amber', 'url' => $url],
            ];
            $upcoming = (clone $today)->where('departure', '>=', $updatedAt->copy()->utc())
                ->whereNotIn('status', ['DEPARTED', 'ARRIVED', 'CANCELLED'])
                ->orderBy('departure')->orderBy('id')->limit(6)
                ->get(['id', 'number', 'origin', 'destination', 'departure', 'gate', 'status']);
            // Nhóm giờ khởi hành theo múi giờ Việt Nam, không phụ thuộc hàm múi giờ riêng của cơ sở dữ liệu.
            $departures = (clone $today)->pluck('departure');
            for ($hour = 0; $hour < 24; $hour += 4) {
                $count = $departures->filter(function ($departure) use ($hour) {
                    $localHour = Carbon::parse($departure, 'UTC')->tz('Asia/Ho_Chi_Minh')->hour;
                    return $localHour >= $hour && $localHour < $hour + 4;
                })->count();
                $volume[] = ['label' => sprintf('%02d–%02dh', $hour, $hour + 4), 'count' => $count];
            }
        } else {
            foreach (array_slice($kpis, 0, 4, true) as $label => $count) {
                $metrics[] = ['label' => $label, 'value' => $count, 'note' => 'Trong phạm vi được phân quyền', 'tone' => 'blue', 'url' => $kpiLinks[$label]];
            }
        }
        $queueTotal = array_sum(array_column($queue, 'count'));

        return compact('tiles', 'kpis', 'kpiLinks', 'updatedAt', 'canViewOperations', 'metrics', 'statusCounts', 'upcoming', 'volume', 'queue', 'queueTotal');
    }
}
