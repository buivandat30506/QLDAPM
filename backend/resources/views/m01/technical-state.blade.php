{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 12/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị trạng thái kỹ thuật của hạ tầng.
--}}@php($conditionTone = ['NORMAL' => 'normal', 'MAINTENANCE' => 'maintenance', 'RESTRICTED' => 'high', 'OUT_OF_SERVICE' => 'unavailable'][$condition ?? ''] ?? 'unknown')
<span class="airport-status airport-status--{{ $conditionTone }}"><span aria-hidden="true"></span>{{ \App\Support\InfrastructureCatalog::CONDITIONS[$condition ?? ''] ?? 'Chưa xác định' }}</span>
