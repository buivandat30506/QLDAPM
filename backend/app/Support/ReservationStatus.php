<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 12/11/2026.
 * Module: Module 2 – Hành khách/Booking/Vé và phụ thuộc.
 * Chức năng: Tổng hợp trạng thái PNR từ các booking ban đầu mà không lưu cột trạng thái mới.
 */

namespace App\Support;

use Illuminate\Support\Collection;

final class ReservationStatus
{
    // Tổng hợp trạng thái từ các vé ban đầu để hiển thị, không lưu thêm trạng thái cho mã đặt chỗ.
    public static function fromBookings(object $reservation, Collection $original): string
    {
        if ($original->isEmpty()) {
            return 'PARTIAL';
        }

        return match (true) {
            $original->contains('status', 'PAYMENT_PENDING') => 'PAYMENT_PENDING',
            $original->every(fn ($b) => $b->status === 'HELD') => now()->lt($reservation->expires_at) ? 'HELD' : 'EXPIRED',
            $original->every(fn ($b) => in_array($b->status, ['CONFIRMED', 'CHECKED_IN', 'BOARDED'])) => 'CONFIRMED',
            $original->every(fn ($b) => $b->status === 'REFUNDED') => 'REFUNDED',
            $original->every(fn ($b) => in_array($b->status, ['EXPIRED', 'CANCELLED'])) => $original->contains('status', 'EXPIRED') ? 'EXPIRED' : 'CANCELLED',
            default => 'PARTIAL',
        };
    }
}
