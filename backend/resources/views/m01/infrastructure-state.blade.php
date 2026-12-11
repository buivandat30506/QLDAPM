{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 12/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị trạng thái hạ tầng.
--}}@php($state = \App\Support\InfrastructureDisplay::state((bool)$effective, $condition ?? null))
<span class="airport-status airport-status--{{ $state['tone'] }}" title="{{ $state['description'] }}"><span aria-hidden="true"></span>{{ $state['label'] }}</span>
