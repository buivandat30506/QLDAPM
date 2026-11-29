{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 13/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị các chuyến dự kiến phát sinh từ kế hoạch.
--}}@extends('m02.layout')
@section('heading','Xem trước đợt phát sinh')
@section('actions')<a href="/workspace/planning/plans/{{ $plan->id }}">← {{ $plan->code }}</a>@endsection
@section('body')
<p class="m02-context">{{ $plan->number }} · {{ $route->origin }} → {{ $route->destination }} · Tàu bay {{ $aircraft->registration }} · Cổng {{ $plan->gate }}</p>
<section class="card-surface"><h2>{{ $plan->number }} · {{ $from }} – {{ $to }}</h2><p>Phiên bản kế hoạch {{ $plan->version }} · {{ count($rows) }} ngày hoạt động. Chưa tạo chuyến mới.</p><div class="m02-table"><table><thead><tr><th>Ngày</th><th>Khởi hành</th><th>Đến</th><th>Kết quả</th><th>Cảnh báo</th></tr></thead><tbody>@foreach($rows as $r)<tr><td>{{ $r['date'] }}</td><td>{{ \App\Support\SchedulingDisplay::time($r['departure'],$r['origin_zone']) }}</td><td>{{ \App\Support\SchedulingDisplay::time($r['arrival'],$r['destination_zone']) }}</td><td><span class="m02-badge {{ $r['status']==='ERROR'?'danger':($r['status']==='READY'?'good':'') }}">{{ ['READY'=>'Sẽ tạo lịch nháp','EXISTS'=>'Đã phát sinh, bỏ qua','ERROR'=>'Cần xử lý'][$r['status']] }}</span>@if($r['existing_id'])<small><a href="/workspace/planning/flights/{{ $r['existing_id'] }}">Xem chuyến</a></small>@endif</td><td>{{ $r['note'] }}@foreach($r['issues'] as $i)<p>{{ $i['reason'] }}</p>@endforeach</td></tr>@endforeach</tbody></table></div>
@if(!collect($rows)->contains('status','ERROR')&&\App\Modules\Shared\Access::allows(auth()->user(),'data_admin','operations'))<form method="post" action="/workspace/planning/plans/{{ $plan->id }}/generate">@csrf<input type="hidden" name="version" value="{{ $plan->version }}"><input type="hidden" name="from" value="{{ $from }}"><input type="hidden" name="to" value="{{ $to }}"><button class="btn btn-primary">Xác nhận phát sinh lịch nháp</button></form>@else<p class="text-muted">Cần xử lý lỗi hoặc người có quyền phát sinh xác nhận.</p>@endif</section>
@endsection
