{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 11/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị lỗi tải dữ liệu hạ tầng.
--}}@error($field)<small class="text-danger" role="alert">{{ $message }}</small>@enderror
@foreach($errors->get($field.'.*') as $messages)
    @foreach($messages as $message)<small class="text-danger d-block" role="alert">{{ $message }}</small>@endforeach
@endforeach
