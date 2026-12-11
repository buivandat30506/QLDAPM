{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 13/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị biểu mẫu lập hoặc sửa kế hoạch bay.
--}}@extends('m02.layout')
@section('heading',$plan?'Sửa kế hoạch '.$plan->code:'Lập lịch bay định kỳ')
@section('actions')<a href="{{ $plan?'/workspace/planning/plans/'.$plan->id:'/workspace/planning?tab=seasons' }}">← Quay lại</a>@endsection
@section('body')
<form method="post" action="/workspace/planning/plans{{ $plan?'/'.$plan->id:'' }}" class="card-surface m02-form">@csrf @if($plan)<input type="hidden" name="version" value="{{ $plan->version }}">@endif
<label>Mã kế hoạch<input name="code" maxlength="60" value="{{ old('code',$plan->code??'') }}" required></label><label>Số hiệu chuyến bay<input name="number" value="{{ old('number',$plan->number??'') }}" pattern="[A-Z]{2}[0-9]{2,5}" placeholder="Ví dụ: AS123" required></label>
@include('m02._route-select')
<label>Tàu bay<select name="aircraft_id" required><option value="">Chọn tàu bay</option>@foreach($aircraft as $a)<option value="{{ $a->id }}" @selected(old('aircraft_id',$plan->aircraft_id??null)==$a->id)>{{ $a->registration }} · {{ $a->type }} · {{ $a->status==='AVAILABLE'?'Khả dụng':'Chưa khả dụng' }}</option>@endforeach</select></label>
<label>Hiệu lực từ ngày<input type="date" name="from_date" value="{{ old('from_date',$plan->from_date??'') }}" required></label><label>Hiệu lực đến ngày<input type="date" name="to_date" value="{{ old('to_date',$plan->to_date??'') }}" required></label>
<fieldset class="m02-full"><legend>Ngày hoạt động trong tuần</legend><div class="m02-weekdays">@foreach([1=>'Thứ Hai',2=>'Thứ Ba',3=>'Thứ Tư',4=>'Thứ Năm',5=>'Thứ Sáu',6=>'Thứ Bảy',7=>'Chủ nhật'] as $value=>$day)<label><input type="checkbox" name="weekdays[]" value="{{ $value }}" @checked(in_array($value,old('weekdays',$plan?json_decode($plan->weekdays,true):[])))>{{ $day }}</label>@endforeach</div></fieldset>
<label>Giờ khởi hành tại sân bay đi <small data-origin-zone>Chọn đường bay để xem múi giờ</small><input type="time" name="local_departure" value="{{ old('local_departure',substr($plan->local_departure??'',0,5)) }}" required></label><label>Thời lượng bay (phút)<input type="number" name="duration_minutes" min="15" max="720" value="{{ old('duration_minutes',$plan->duration_minutes??'') }}" required><small>Giờ đến được tính theo thời lượng bay và múi giờ sân bay đến: <span data-destination-zone>chọn đường bay</span>.</small></label>
<label>Cổng tại sân bay đi<select name="gate" required data-plan-gate><option value="">Chọn cổng</option>@foreach($gates as $g)<option value="{{ $g->code }}" data-airport="{{ $g->airport_code }}" @selected(old('gate',$plan->gate??'')===$g->code&&($routes->firstWhere('id',old('route_id',$plan->route_id??null))?->origin===$g->airport_code))>{{ $g->airport_code }} · {{ $g->code }}</option>@endforeach</select></label>
<label>Giá bán (VND)<input type="number" name="sale_price" min="1000" max="100000000" value="{{ old('sale_price',$plan->sale_price??'') }}" required></label>
<label>Trạng thái kế hoạch<select name="status"><option value="DRAFT">Kế hoạch đang dùng</option><option value="ARCHIVED" @selected(old('status',$plan->status??'')==='ARCHIVED')>Lưu trữ, ngừng phát sinh</option></select></label>
<div class="m02-full"><p class="text-muted">Hiệu lực kế hoạch có thể dài hơn 31 ngày. Mỗi đợt xem trước và phát sinh tối đa 31 ngày. Kế hoạch đã phát sinh chuyến chỉ được thay đổi trạng thái lưu trữ; tạo kế hoạch mới để đổi quy luật.</p><button class="btn btn-primary">Lưu kế hoạch</button></div></form>
@endsection
