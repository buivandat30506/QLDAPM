{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 13/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị danh sách đường bay và các bộ lọc.
--}}@extends('m02.layout')
@section('title','Đường bay · Airline Smart')
@section('heading','Đường bay')
@section('actions')<a class="btn btn-primary" href="/workspace/catalog/routes/new">Thêm đường bay</a>@endsection
@section('body')
<form method="get" class="card-surface m02-filters"><input type="hidden" name="flow" value="routes">
<label>Tìm đường bay<input name="q" value="{{ request('q') }}" placeholder="Mã, tên sân bay hoặc mã đường bay"></label>
@foreach(['origin'=>'Sân bay đi','destination'=>'Sân bay đến'] as $field=>$label)<label>{{ $label }}<select name="{{ $field }}"><option value="">Tất cả</option>@foreach($airports as $a)<option value="{{ $a->code }}" @selected(request($field)===$a->code)>{{ $a->code }} · {{ $a->name }}</option>@endforeach</select></label>@endforeach
<label>Trạng thái<select name="active"><option value="">Tất cả</option><option value="1" @selected(request('active')==='1')>Đang khai thác</option><option value="0" @selected(request('active')==='0')>Ngừng khai thác</option></select></label><div class="m02-actions"><button class="btn btn-primary">Lọc</button><a class="btn btn-outline-secondary" href="?flow=routes">Xóa lọc</a></div></form>
<section class="card-surface"><h2>Danh sách đường bay <small>{{ $routes->total() }} đường bay</small></h2><div class="m02-table"><table><thead><tr><th>Sân bay đi</th><th>Sân bay đến</th><th>Thời gian bay dự kiến</th><th>Khoảng cách</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>@forelse($routes as $r)<tr><td><strong>{{ $r->origin }}</strong><small>{{ $r->origin_name }}</small></td><td><strong>{{ $r->destination }}</strong><small>{{ $r->destination_name }}</small></td><td>{{ $r->duration_minutes }} phút</td><td>{{ number_format($r->distance_km) }} km</td><td><span class="m02-badge {{ $r->active?'good':'' }}">{{ $r->active?'Đang khai thác':'Ngừng khai thác' }}</span></td><td><a href="/workspace/catalog/routes/{{ $r->id }}">Xem chi tiết →</a></td></tr>@empty<tr><td colspan="6">Không tìm thấy đường bay phù hợp.</td></tr>@endforelse</tbody></table></div>{{ $routes->links('m02.pagination') }}</section>
<details class="card-surface m02-disclosure" @if(request()->has('pending_page')) open @endif><summary>Thay đổi chờ phê duyệt <span class="m02-badge">{{ $pending->total() }}</span></summary><div class="m02-disclosure-body">@forelse($pending as $p)<div class="m02-history"><strong>{{ $p->origin }} → {{ $p->destination }}</strong><p>{{ $p->reason }}</p><a href="/workspace/catalog/routes/{{ $p->record_id }}#changes">Xem nội dung và phê duyệt →</a></div>@empty<p class="text-muted">Không có thay đổi đang chờ phê duyệt.</p>@endforelse{{ $pending->links('m02.pagination') }}</div></details>
@endsection
