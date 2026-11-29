{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 12/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị tổng quan hạ tầng của sân bay.
--}}@php
    $groups = app(\App\Modules\Operations\InfrastructureRepository::class)->listing($airport->code)->select('group_code')->selectRaw('COUNT(*) AS total')->groupBy('group_code')->pluck('total','group_code');
@endphp
<section class="airport-card" id="airport-infrastructure"><div class="airport-card-heading"><div><h2>Cơ sở hạ tầng tại {{ $airport->code }}</h2><p class="subtle">Một hồ sơ cho mỗi đối tượng vật lý; chỉ hiển thị các nhóm có dữ liệu thật.</p></div><a class="btn btn-primary" href="{{ \App\Support\AirportWorkspace::url(['flow'=>'infrastructure','airport'=>$airport->code]) }}">Xem toàn bộ hạ tầng</a></div>@forelse($groups as $key=>$total)<div class="airport-summary-row"><span>{{ \App\Support\InfrastructureCatalog::GROUPS[$key] ?? $key }}</span><a href="{{ \App\Support\AirportWorkspace::url(['flow'=>'infrastructure','airport'=>$airport->code,'group'=>$key]) }}">{{ $total }} hạng mục →</a></div>@empty<p class="subtle">Chưa có cơ sở hạ tầng được khai báo tại sân bay.</p>@endforelse</section>
