{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 12/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị danh sách sân bay và bộ lọc tìm kiếm.
--}}@extends('layouts.app')
@section('title', 'Danh sách sân bay · Airline Smart')
@section('content')
@php($aw = \App\Support\AirportWorkspace::class)
@php($canEdit = \App\Modules\Shared\Access::allows(auth()->user(), 'data_admin'))
@php($statusScopes = \App\Support\AirportStatusAuthority::scopes(auth()->user()))
<div class="airport-page" data-airport-page>
    <header class="airport-hero"><div><span class="eyebrow">M01 · Dữ liệu nền và sân bay</span><h1>Danh sách sân bay</h1><p class="subtle">Chọn sân bay để xem hồ sơ, trạng thái vận hành và cơ sở hạ tầng.</p></div>@if($canEdit)<a class="btn btn-primary" href="#airport-create">Thêm sân bay</a>@endif</header>
    <section class="airport-card">
        <form method="get" class="airport-filters" data-airport-loading><input type="hidden" name="flow" value="airports"><label for="airport-query">Tìm sân bay<input type="search" class="form-control" id="airport-query" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Mã IATA, tên hoặc thành phố"></label><button class="btn btn-primary" type="submit">Tìm kiếm</button>@if(request('q'))<a class="btn btn-outline-secondary" href="{{ $aw::url(['flow' => 'airports']) }}">Xóa lọc</a>@endif<span class="airport-loading" data-airport-loading-status role="status" hidden>Đang tải danh sách…</span></form>
        <div class="table-responsive"><table class="table airport-table align-middle"><caption class="visually-hidden">Danh sách sân bay và trạng thái vận hành được ghi nhận</caption><thead><tr><th>Mã sân bay</th><th>Tên sân bay</th><th>Thành phố</th><th>Múi giờ</th><th>Trạng thái vận hành</th><th>Thao tác</th></tr></thead><tbody>
            @forelse($airports as $airport)
                @php($detail = '/workspace/catalog/airports/'.$airport->code.'?'.http_build_query($context))
                <tr><td><strong>{{ $airport->code }}</strong></td><td><a class="airport-name" href="{{ $detail }}">{{ $airport->name }}</a></td><td>{{ $airport->city }}</td><td><span class="airport-timezone">{{ $airport->timezone }}</span></td><td><div class="airport-list-status">@include('m01.status', ['status' => $airport->operational_status ?? null])@include('m01.airport-status-time')@if(in_array('*', $statusScopes, true) || in_array($airport->code, $statusScopes, true))<a class="airport-status-change" href="{{ $detail.'&edit_status=1#airport-operation' }}">Đổi trạng thái</a>@endif</div></td><td><a class="airport-detail-link" href="{{ $detail }}" aria-label="Xem chi tiết sân bay {{ $airport->code }}">Xem chi tiết <span aria-hidden="true">→</span></a></td></tr>
            @empty<tr><td colspan="6"><div class="airport-empty"><strong>{{ request('q') ? 'Không tìm thấy sân bay' : 'Chưa có sân bay' }}</strong><p>{{ request('q') ? 'Thử mã, tên hoặc thành phố khác.' : 'Chưa có dữ liệu trong phạm vi truy cập của bạn.' }}</p></div></td></tr>@endforelse
        </tbody></table></div>
        <div class="airport-pagination"><span>{{ $airports->total() }} sân bay</span>{{ $airports->links('pagination::bootstrap-5') }}</div>
    </section>
    @if($canEdit)
    <details class="airport-card airport-disclosure" id="airport-create"><summary>Thêm sân bay</summary><form class="airport-form" method="post" action="/workspace/actions/airport">@csrf<div class="airport-form-grid"><label>Mã IATA<input class="form-control" name="code" required pattern="[A-Z]{3}" maxlength="3" placeholder="Ví dụ: HAN" value="{{ old('code') }}"></label><label>Tên sân bay<input class="form-control" name="name" required maxlength="120" value="{{ old('name') }}"></label><label>Thành phố<input class="form-control" name="city" required maxlength="100" value="{{ old('city') }}"></label><label>Múi giờ IANA<input class="form-control" name="timezone" required placeholder="Asia/Ho_Chi_Minh" value="{{ old('timezone') }}"></label></div><button class="btn btn-primary" type="submit">Tạo sân bay</button></form></details>
    <details class="airport-card airport-disclosure" @if(request()->has('imports_page')) open @endif><summary>Nhập, xuất và đề nghị nhập sân bay</summary><div class="airport-form"><p class="subtle">CSV UTF-8, tối đa 200 dòng / 1 MB. Bản ghi nhập cần người khác duyệt trước khi có hiệu lực.</p><form method="post" action="/workspace/master/import" enctype="multipart/form-data">@csrf<label for="airport-csv">Tệp sân bay<input type="file" class="form-control" id="airport-csv" name="file" accept=".csv,.txt" required></label><button type="submit" class="btn btn-primary mt-3">Đưa vào hàng chờ duyệt</button></form><div class="airport-inline-links"><a href="/airports-import-template.csv" download>Tải mẫu CSV</a><a href="/workspace/master/export/airports">Xuất danh mục sân bay</a></div><a href="/workspace/catalog?flow=routes">Quản lý tuyến đường bay</a>@include('m01.import-export-links')<h3 class="mt-4">Đề nghị nhập đang chờ duyệt</h3>@forelse($pendingImports as $change)<article class="airport-history-row"><div><strong>{{ $change->record_id }}</strong><span>{{ $change->reason }}</span></div>@if((int)$change->created_by !== (int)auth()->id())<form method="post" action="/workspace/actions/master_approve">@csrf<input type="hidden" name="change_id" value="{{ $change->id }}"><button class="btn btn-outline-primary" type="submit">Duyệt nhập sân bay</button></form>@else<small class="subtle">Chờ người khác duyệt</small>@endif</article>@empty<p class="subtle">Chưa có đề nghị nhập chờ xử lý.</p>@endforelse{{ $pendingImports->links('pagination::bootstrap-5') }}</div></details>
    @endif
</div>
@endsection
