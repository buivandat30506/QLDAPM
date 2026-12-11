{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 13/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị kết quả rà soát một đợt chuyến bay.
--}}@extends('m02.layout')
@section('heading',$action==='submit'?'Gửi phê duyệt lịch bay':'Phê duyệt và công bố lịch bay')
@section('actions')<a href="/workspace/planning?tab=review">← Lịch chờ xử lý</a>@endsection
@section('body')
<nav class="m02-actions m02-context"><a href="{{ '/workspace/planning?'.http_build_query(['tab'=>'flights','flight_ids'=>$ids]) }}">Xem các chuyến vừa xử lý</a><a href="{{ '/workspace/planning?'.http_build_query(['tab'=>'review','lane'=>$action==='publish'?'published':'pending','flight_ids'=>$ids]) }}">Mở danh sách {{ $action==='publish'?'đã công bố':'chờ phê duyệt' }}</a>@if($action==='publish'&&$applied&&\App\Modules\Shared\Access::allows(auth()->user(),'operations','ops_manager'))<a href="{{ '/workspace/operations/flights?'.http_build_query(['flight_ids'=>$ids]) }}">Theo dõi trong điều hành M03 →</a>@endif</nav>
<section class="card-surface"><h2>{{ $message }}</h2><div class="m02-table"><table><thead><tr><th>Chuyến bay</th><th>Kiểm tra tàu bay / điều kiện</th><th>Kết quả</th></tr></thead><tbody>@foreach($rows as $r)<tr><td><a href="/workspace/planning/flights/{{ $r['flight']->id }}">{{ $r['flight']->number }}</a><small>{{ $r['flight']->origin }} → {{ $r['flight']->destination }}</small></td><td>@forelse($r['issues'] as $i)<p><span class="m02-badge {{ $i['severity']==='blocking'?'danger':'warning' }}">{{ $i['severity']==='blocking'?'Cần xử lý':'Cảnh báo' }}</span> {{ $i['reason'] }}</p>@empty{{ $r['already']?'Đã xử lý, sẽ bỏ qua':'Không phát hiện lỗi tàu bay trong lần kiểm tra này' }}@endforelse</td><td>{{ $r['result'] }}</td></tr>@endforeach</tbody></table></div>
@if(!$applied&&!collect($rows)->contains(fn($r)=>collect($r['issues'])->contains('severity','blocking'))&&collect($rows)->contains(fn($r)=>!$r['already']))
<p class="text-muted">{{ $action==='publish'?'Xác nhận sẽ phê duyệt và công bố cả đợt. Hệ thống kiểm tra lại tàu bay, tổ bay và cổng; nếu một chuyến không đạt, cả đợt được hoàn tác.':'Xác nhận sẽ gửi các lịch nháp để người quản lý độc lập phê duyệt.' }}</p><form method="post" action="/workspace/planning/batch">@csrf<input type="hidden" name="action" value="{{ $action }}"><input type="hidden" name="apply" value="1">@foreach($ids as $id)<input type="hidden" name="flight_ids[]" value="{{ $id }}">@endforeach<button class="btn btn-primary">{{ $action==='submit'?'Xác nhận gửi phê duyệt':'Xác nhận phê duyệt và công bố' }}</button></form>@endif</section>
@endsection
