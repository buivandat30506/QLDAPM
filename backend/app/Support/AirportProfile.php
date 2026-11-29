<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 12/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Quy tắc dữ liệu hồ sơ, snapshot và đối chiếu khác biệt.
 */

namespace App\Support;

final class AirportProfile
{
    public const FIELDS = ['name'=>'Tên sân bay', 'city'=>'Thành phố', 'timezone'=>'Múi giờ'];

    // Trả tập quy tắc kiểm tra dữ liệu hồ sơ.
    public static function rules(): array
    {
        return ['name'=>'required|string|max:120', 'city'=>'required|string|max:100', 'timezone'=>'required|timezone', 'reason'=>'required|string|min:5|max:255'];
    }

    // Chụp thông tin hồ sơ sân bay để đối chiếu thay đổi.
    public static function snapshot(object $airport): array
    {
        return array_intersect_key((array) $airport, self::FIELDS);
    }

    // Đối chiếu dữ liệu trước/sau và lấy các thuộc tính thực sự thay đổi.
    public static function differences(array $before, array $after): array
    {
        $labels = self::FIELDS + ['icao'=>'Mã ICAO', 'country_code'=>'Mã quốc gia', 'latitude'=>'Vĩ độ', 'longitude'=>'Kinh độ', 'operational_status'=>'Trạng thái vận hành', 'operational_status_note'=>'Ghi chú'];
        $result = [];
        foreach ($after as $field=>$value) {
            $old = $before[$field] ?? null;
            if (! isset($labels[$field]) || $old === $value) {
                continue;
            }
            $format = fn ($v) => $v === null || $v === '' ? 'Chưa ghi nhận' : ($field === 'operational_status' ? AirportWorkspace::status($v)['label'] : (string) $v);
            $result[] = ['label'=>$labels[$field], 'before'=>$format($old), 'after'=>$format($value)];
        }
        return $result;
    }

    // Đọc dữ liệu hồ sơ sân bay từ JSON.
    public static function decode(?string $value): array
    {
        $decoded = json_decode($value ?? '', true);
        return is_array($decoded) ? $decoded : [];
    }
}
