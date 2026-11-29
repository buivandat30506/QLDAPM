<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 12/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Nhãn kế hoạch/trạng thái và chuyển đổi thời gian UTC/múi giờ sân bay.
 */

namespace App\Support;

use Carbon\Carbon;

final class SchedulingDisplay
{
    // Tạo tiêu đề kế hoạch bay và giữ mã người dùng đã đặt.
    public static function planTitle(object $plan): string
    {
        if ($plan->from_date === $plan->to_date) {
            return 'Lịch bay ngày '.Carbon::parse($plan->from_date)->format('d/m/Y');
        }

        // Đổi mã trình diễn tự sinh thành nhãn hiển thị, giữ nguyên mã kế hoạch do người dùng đặt.
        if (preg_match('/^M02-[A-F0-9]{6}-(DAILY|WEEKLY|LONG|MANUAL)$/', $plan->code, $match)) {
            return [
                'DAILY' => 'Lịch bay hằng ngày',
                'WEEKLY' => 'Lịch bay theo tuần',
                'LONG' => 'Lịch bay dài hạn',
                'MANUAL' => 'Kế hoạch phát sinh theo đợt',
            ][$match[1]];
        }

        return $plan->code;
    }

    // Hiển thị thời điểm UTC theo múi giờ sân bay và định dạng đang dùng.
    public static function time(?string $utc, ?string $zone): string
    {
        return $utc ? Carbon::parse($utc, 'UTC')->setTimezone($zone ?: 'UTC')->format('H:i d/m/Y').' · '.($zone ?: 'UTC') : 'Chưa ghi nhận';
    }

    // Đổi trạng thái chuyến thành nhãn giai đoạn khai thác.
    public static function stage(object $flight): string
    {
        if ($flight->published_at) {
            return 'Đã phê duyệt';
        }

        return ['DRAFT' => 'Nháp', 'PENDING' => 'Chờ phê duyệt'][$flight->status] ?? 'Lịch khai thác';
    }

    // Tạo nhãn tình trạng công bố của chuyến.
    public static function publication(object $flight): string
    {
        return $flight->published_at ? 'Đã công bố' : (in_array($flight->status, ['DRAFT', 'PENDING'], true) ? 'Chưa công bố' : 'Chưa ghi nhận thời điểm công bố');
    }

    // Chuyển giờ địa phương sang UTC và kiểm tra giờ không tồn tại/không duy nhất.
    public static function local(string $date, string $time, string $zone): Carbon
    {
        $text = $date.' '.substr($time, 0, 5);
        $naive = strtotime($text.' UTC');
        $tz = new \DateTimeZone($zone);
        $matches = [];
        foreach ($tz->getTransitions($naive - 86400, $naive + 86400) ?: [] as $transition) {
            $candidate = Carbon::createFromTimestampUTC($naive - $transition['offset']);
            if ($candidate->copy()->setTimezone($zone)->format('Y-m-d H:i') === $text) {
                $matches[$candidate->timestamp] = $candidate;
            }
        }
        abort_unless(count($matches) === 1, 422, 'Giờ địa phương không tồn tại hoặc bị lặp do đổi giờ theo mùa; cần chọn thời điểm rõ ràng.');

        return array_values($matches)[0];
    }
}
