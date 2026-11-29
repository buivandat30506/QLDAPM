{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 09/11/2026.
Module: Module 2 – Hành khách/Booking/Vé và phụ thuộc.
Chức năng: Hiển thị thông tin hành trình trước khi nhập hành khách.
--}}@extends('layouts.app')
@section('title', 'Thông tin chuyến bay · Airline Smart')
@section('content')
<div class="trip-preview-page">@include('partials.trip-preview', ['inModal'=>false])</div>
@endsection
