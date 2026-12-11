{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 12/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị chú giải trạng thái sân bay.
--}}<details class="airport-status-legend"><summary>Chú giải trạng thái sân bay</summary><ul>@foreach(\App\Support\AirportWorkspace::STATUSES as $state)<li><span class="airport-status airport-status--{{ $state['tone'] }}"><span aria-hidden="true"></span>{{ $state['label'] }}</span> {{ $state['description'] }}</li>@endforeach</ul></details>
