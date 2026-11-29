{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 12/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị thông tin tài nguyên và lịch phân bổ gần nhất.
--}}@extends('layouts.app')
@section('title', $record->code.' · Chi tiết hạ tầng · Airline Smart')
@section('content')
@php
    $aw = \App\Support\AirportWorkspace::class;
    $ui = \App\Support\Ui::class;
    $canEdit = \App\Modules\Shared\Access::allows(auth()->user(), 'data_admin');
@endphp
<div class="airport-page" data-airport-page>
    <a class="airport-back" href="{{ $aw::url($context) }}">← Quay lại cơ sở hạ tầng {{ $airport->code }}</a>
    <header class="airport-hero"><div><span class="eyebrow">{{ $airport->code }} · {{ $airport->name }}</span><h1>{{ $record->code }}</h1><p class="subtle">{{ $aw::TYPES[$record->type] ?? $record->type }}@if($source === 'areas') · {{ $record->name }} @endif</p></div>@include('m01.status', ['available' => (bool)$record->active])</header>
    <section class="airport-card"><h2>Thông tin {{ $source === 'areas' ? 'khu vực' : 'tài nguyên' }}</h2><dl class="airport-info"><div><dt>Mã</dt><dd>{{ $record->code }}</dd></div><div><dt>Loại</dt><dd>{{ $aw::TYPES[$record->type] ?? $record->type }}</dd></div><div><dt>Sân bay</dt><dd><a href="/workspace/catalog/airports/{{ $airport->code }}">{{ $airport->code }} · {{ $airport->name }}</a></dd></div><div><dt>Nhà ga / khu vực cha</dt><dd>{{ $source === 'areas' ? ($parent ? $parent->code.' · '.$parent->name : 'Không có khu vực cha được khai báo') : 'Danh mục tài nguyên chưa có quan hệ với khu vực' }}</dd></div><div><dt>Trạng thái danh mục</dt><dd>@include('m01.status', ['available' => (bool)$record->active])</dd></div>@if(isset($record->created_at))<div><dt>Tạo lúc (giờ Việt Nam)</dt><dd>{{ $ui::date($record->created_at) }}</dd></div>@endif</dl>
        @if($source === 'areas' && !empty($record->metadata))<details class="airport-inline-detail"><summary>Thông tin bổ sung đã lưu</summary>@include('m01.value-list', ['values' => json_decode($record->metadata, true) ?? []])</details>@endif
    </section>
    @if($source === 'resources')
        <section class="airport-card"><h2>Lịch phân bổ gần nhất</h2><p class="subtle">Lịch M18 được đọc để tham khảo; nhãn khả dụng ở trên chỉ phản ánh hiệu lực danh mục. Thời gian bên dưới theo giờ Việt Nam (UTC+7).</p><div class="table-responsive"><table class="table airport-table"><thead><tr><th>Chuyến bay</th><th>Bắt đầu</th><th>Kết thúc</th><th>Lý do</th></tr></thead><tbody>@forelse($allocations as $allocation)<tr><td>{{ $allocation->number }}</td><td>{{ $ui::date($allocation->starts_at) }}</td><td>{{ $ui::date($allocation->ends_at) }}</td><td>{{ \App\Support\ProductText::reason($allocation->reason) }}</td></tr>@empty<tr><td colspan="4" class="subtle">Chưa có phân bổ được lưu cho tài nguyên này.</td></tr>@endforelse</tbody></table></div>@if(\App\Modules\Shared\Access::allows(auth()->user(), 'operations'))<a href="/workspace/resources">Đi tới phân bổ tài nguyên M18 →</a>@endif</section>
        @if($canEdit)<details class="airport-card airport-disclosure" id="resource-edit"><summary>Đề nghị đổi khả dụng {{ $record->code }}</summary><form method="post" action="/workspace/catalog/infrastructure/resources/{{ $record->id }}/changes" class="airport-form">@csrf<div class="airport-form-grid"><label>Trạng thái danh mục<select class="form-select" name="active" required><option value="1" @selected((string)old('active', (int)$record->active) === '1')>Khả dụng</option><option value="0" @selected((string)old('active', (int)$record->active) === '0')>Không khả dụng</option></select></label><label>Lý do<textarea class="form-control" name="reason" required minlength="5" maxlength="255">{{ old('reason') }}</textarea></label></div><button type="submit" class="btn btn-primary">Gửi đề nghị</button><p class="subtle">Cần người duyệt độc lập. Quy tắc không ngừng tài nguyên còn phân bổ hiệu lực vẫn được áp dụng.</p></form></details>@endif
        <section class="airport-card"><h2>Đề nghị thay đổi gần nhất</h2>@forelse($changes as $change)<article class="airport-history-row"><div><strong>{{ $ui::label($change->status) }}</strong><span>{{ \App\Support\ProductText::reason($change->reason) }}</span><small>{{ $ui::date($change->created_at) }}</small></div>@if($canEdit && $change->status === 'PENDING' && (int)$change->created_by !== (int)auth()->id())<form method="post" action="/workspace/actions/master_approve">@csrf<input type="hidden" name="change_id" value="{{ $change->id }}"><button class="btn btn-outline-primary" type="submit">Duyệt đề nghị</button></form>@endif</article>@empty<p class="subtle">Chưa có đề nghị thay đổi.</p>@endforelse</section>
    @endif
</div>
@endsection
