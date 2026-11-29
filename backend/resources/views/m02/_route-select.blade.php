{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 12/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị bộ chọn đường bay.
--}}<label>Đường bay<select name="route_id" required data-plan-route><option value="">Chọn đường bay</option>@foreach($routes as $r)<option value="{{ $r->id }}" data-origin="{{ $r->origin }}" data-origin-zone="{{ $r->origin_zone }}" data-destination-zone="{{ $r->destination_zone }}" @selected(old('route_id',$plan->route_id??request('route_id'))==$r->id)>{{ $r->origin }} → {{ $r->destination }} · {{ $r->duration_minutes }} phút{{ !$r->active?' · Ngừng khai thác':'' }}</option>@endforeach</select></label>
