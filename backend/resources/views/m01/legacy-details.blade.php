{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 12/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị thông tin hạ tầng từ hồ sơ khu vực cũ.
--}}@if($legacyArea && !empty($legacyArea->metadata))
<section class="airport-card"><h2>Thông tin bổ sung từ hồ sơ khu vực</h2>@include('m01.value-list', ['values' => json_decode($legacyArea->metadata, true) ?? []])</section>
@endif
