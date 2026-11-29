{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 11/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị thời điểm cập nhật trạng thái sân bay.
--}}@if(!empty($airport->operational_status_updated_at))
    <time class="airport-status-updated" datetime="{{ \Carbon\Carbon::parse($airport->operational_status_updated_at)->toIso8601String() }}">Cập nhật: {{ \App\Support\Ui::date($airport->operational_status_updated_at) }}</time>
@else
    <span class="airport-status-updated">Chưa cập nhật</span>
@endif
