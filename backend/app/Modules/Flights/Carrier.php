<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 06/11/2026.
 * Module: Module 2 – Hành khách/Booking/Vé và phụ thuộc.
 * Chức năng: Tra tên hãng bay từ mã hãng phục vụ thông tin chuyến.
 */

namespace App\Modules\Flights;

final class Carrier
{
    public const NAMES = ['AS' => 'Airline Smart', 'VN' => 'Vietnam Airlines', 'VJ' => 'Vietjet Air', 'QH' => 'Bamboo Airways', 'VU' => 'Vietravel Airlines'];

    // Đổi mã hãng bay thành tên hiển thị.
    public static function name(string $code): string
    {
        return self::NAMES[$code] ?? $code;
    }
}
