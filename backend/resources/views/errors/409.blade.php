{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 30/10/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị thông báo xung đột trạng thái dữ liệu.
--}}@extends('layouts.app')
@section('content')<section class="card-surface auth-panel"><div class="eyebrow">Không thể thực hiện thao tác</div><h2>Trạng thái đã thay đổi</h2><p role="alert">{{ $exception->getMessage() }}</p><a href="{{ auth()->check()&&auth()->user()->role==='airport_agent'?'/staff':'/journeys' }}" class="btn btn-primary">Quay lại và kiểm tra</a></section>@endsection
