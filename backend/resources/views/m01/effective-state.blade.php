{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 11/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị trạng thái hiệu lực của hạ tầng.
--}}<span class="airport-status airport-status--{{ $effective ? 'normal' : 'unavailable' }}"><span aria-hidden="true"></span>{{ $effective ? 'Có hiệu lực' : 'Ngừng hiệu lực' }}</span>
