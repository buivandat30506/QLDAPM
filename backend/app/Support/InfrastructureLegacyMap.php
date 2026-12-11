<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 12/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Ánh xạ loại hạ tầng lịch sử sang danh mục đã thu gọn.
 */

namespace App\Support;

// Chỉ dùng phân loại lịch sử để tham chiếu, không làm danh mục nhập liệu hiện hành.
final class InfrastructureLegacyMap
{
    public const CONVERSIONS = [
        'PASSENGER_TERMINAL' => ['TERMINAL', 'terminals', ['terminal_kind' => 'PASSENGER']],
        'CARGO_TERMINAL' => ['TERMINAL', 'terminals', ['terminal_kind' => 'CARGO']],
        'LEVEL' => ['ZONE', 'zones', ['zone_function' => 'LEVEL']],
        'DEPARTURE_HALL' => ['ZONE', 'zones', ['zone_function' => 'DEPARTURE_HALL']],
        'ARRIVAL_HALL' => ['ZONE', 'zones', ['zone_function' => 'ARRIVAL_HALL']],
        'CHECKIN_AREA' => ['ZONE', 'zones', ['zone_function' => 'CHECKIN']],
        'SECURITY_AREA' => ['ZONE', 'zones', ['zone_function' => 'SECURITY']],
        'IMMIGRATION_AREA' => ['ZONE', 'zones', ['zone_function' => 'IMMIGRATION']],
        'CUSTOMS_AREA' => ['ZONE', 'zones', ['zone_function' => 'CUSTOMS']],
        'WAITING_AREA' => ['ZONE', 'zones', ['zone_function' => 'WAITING']],
        'CLAIM_AREA' => ['ZONE', 'zones', ['zone_function' => 'BAGGAGE_CLAIM']],
        'BAG_SORTING_AREA' => ['ZONE', 'zones', ['zone_function' => 'BAG_SORTING']],
        'BAG_MAKEUP_AREA' => ['ZONE', 'zones', ['zone_function' => 'BAG_MAKEUP']],
        'BAG_DROP' => ['COUNTER', 'counters', ['counter_service' => 'BAG_DROP']],
        'ARRIVAL_BELT' => ['BELT', 'belts', ['baggage_flow' => 'ARRIVAL']],
        'DEPARTURE_BELT' => ['BELT', 'belts', ['baggage_flow' => 'DEPARTURE']],
        'TAXILANE' => ['TAXIWAY', 'taxiways', ['taxiway_function' => 'STAND_ACCESS']],
    ];

    // Đọc danh mục loại hạ tầng lịch sử được lưu trong dữ liệu tham chiếu.
    public static function archivedTypes(): array
    {
        return json_decode(file_get_contents(database_path('data/infrastructure-types-v1.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    // Xác định các mã loại cũ không còn trong danh mục hiện hành.
    public static function retired(): array
    {
        return array_values(array_diff(array_column(self::archivedTypes(), 'code'), array_keys(InfrastructureCatalog::LABELS)));
    }
}
