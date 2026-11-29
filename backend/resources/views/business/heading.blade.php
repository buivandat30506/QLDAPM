{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 06/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị tiêu đề và mô tả màn hình nghiệp vụ.
--}}@php($ui=\App\Support\Ui::class)
@php($biz=\App\Support\BusinessUi::class)
<div class="business-heading"><div class="eyebrow">Airline Smart</div><h1>{{ $title }}</h1>@if(!empty($description))<p class="subtle">{{ $description }}</p>@endif</div>
