<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 06/11/2026.
 * Module: Module 2 – Hành khách/Booking/Vé và phụ thuộc.
 * Chức năng: Mã hóa/giải mã dữ liệu chi tiết hành khách và liên hệ.
 */

namespace App\Modules\Booking;

use Illuminate\Support\Facades\Crypt;

class TripDetails
{
    public const COUNTRIES = ['VN' => 'Việt Nam', 'US' => 'Hoa Kỳ', 'GB' => 'Vương quốc Anh', 'AU' => 'Úc', 'JP' => 'Nhật Bản', 'KR' => 'Hàn Quốc', 'CN' => 'Trung Quốc', 'SG' => 'Singapore', 'TH' => 'Thái Lan', 'FR' => 'Pháp', 'DE' => 'Đức', 'ZZ' => 'Quốc tịch khác'];

    // Mã hóa thông tin liên hệ và giấy tờ hành khách.
    public static function encode(?array $details): ?string
    {
        return $details ? Crypt::encryptString(json_encode($details, JSON_THROW_ON_ERROR)) : null;
    }

    // Giải mã thông tin liên hệ và giấy tờ hành khách.
    public static function decode(?string $value): array
    {
        return $value ? json_decode(Crypt::decryptString($value), true, 16, JSON_THROW_ON_ERROR) : [];
    }
}
