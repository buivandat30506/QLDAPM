{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 13/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị thông báo chức năng chưa khả dụng.
--}}@extends('layouts.app')
@section('title', $title.' · Airline Smart')
@section('content')
<div class="page-heading"><h1>{{ $title }}</h1></div>
<section class="card-surface empty" aria-label="Trạng thái nội dung">
    <span aria-hidden="true">◇</span>
    <h2>Chưa có thông tin hiển thị</h2>
    <p class="subtle">Không có nội dung tại khu vực này trong phiên bản hiện tại.</p>
</section>
@endsection
