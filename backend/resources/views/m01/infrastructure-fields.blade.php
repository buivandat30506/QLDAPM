{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 12/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị các trường nhập thông tin hạ tầng.
--}}@php($catalog = \App\Support\InfrastructureCatalog::class)
<input type="hidden" name="airport_code" value="{{ $airport->code }}"><input type="hidden" name="type_code" value="{{ $type['code'] }}">
<div class="airport-form-grid">
    @if(!$record)<label>Mã hạ tầng<input class="form-control" name="code" maxlength="60" required placeholder="{{ $catalog::CODE_PREFIXES[$type['code']] ?? '' }}01" value="{{ old('code') }}"><small class="subtle">Mã nội bộ duy nhất tại sân bay.@if($type['code'] === 'RUNWAY') Hướng khai thác được khai báo riêng.@endif</small>@include('m01.infra-error',['field'=>'code'])</label>@else<input type="hidden" name="code" value="{{ $record->code }}">@endif
    <label>Tên riêng đã xác nhận (tùy chọn)<input class="form-control" name="name" maxlength="160" value="{{ old('name', $record->name ?? '') }}">@include('m01.infra-error',['field'=>'name'])</label>
    @include('m01.infrastructure-location-field')
    <label>Hiệu lực danh mục<select class="form-select" name="active" required><option value="1" @selected((string)old('active', (int)($record->active ?? true)) === '1')>Có hiệu lực</option><option value="0" @selected((string)old('active', (int)($record->active ?? true)) === '0')>Ngừng hiệu lực</option></select>@include('m01.infra-error',['field'=>'active'])</label>
    <label>Tình trạng vận hành đã ghi nhận<select class="form-select" name="technical_state"><option value="">Chưa xác định</option>@foreach($catalog::CONDITIONS as $key => $label)<option value="{{ $key }}" @selected(old('technical_state', $record ? $record->technical_state : 'NORMAL') === $key)>{{ $label }}</option>@endforeach</select>@include('m01.infra-error',['field'=>'technical_state'])</label>
</div>
<label>Mô tả<textarea class="form-control" name="description" rows="3" maxlength="4000">{{ old('description', $record->description ?? '') }}</textarea>@include('m01.infra-error',['field'=>'description'])</label>
@include('m01.infrastructure-attributes')
@if($type['code'] === 'GATE')
<fieldset class="infra-fieldset"><legend>Khả năng của cùng một cổng vật lý</legend><div class="airport-form-grid">@foreach(['serves_departures'=>'Phục vụ khởi hành','serves_arrivals'=>'Phục vụ chuyến đến'] as $field=>$label)<label>{{ $label }}<select class="form-select" name="{{ $field }}"><option value="">Chưa khai báo</option><option value="1" @selected((string)old($field, $profile[$field] ?? '') === '1')>Có</option><option value="0" @selected((string)old($field, $profile[$field] ?? '') === '0')>Không</option></select>@include('m01.infra-error',['field'=>$field])</label>@endforeach</div><label class="mt-3">Vị trí đỗ liên kết (quan hệ đã xác nhận)<select class="form-select" name="stand_ids[]" multiple size="4">@foreach($standChoices as $stand)<option value="{{ $stand->id }}" @selected(in_array($stand->id, old('stand_ids', $linkedStands)))>{{ \App\Support\InfrastructureDisplay::name($stand) }}</option>@endforeach</select><small class="subtle">Giữ Ctrl hoặc Command để chọn nhiều; không chọn khi chưa có quan hệ thực tế.</small>@include('m01.infra-error',['field'=>'stand_ids'])</label></fieldset>
@elseif($type['code'] === 'RUNWAY')
<fieldset class="infra-fieldset"><legend>Đường băng vật lý và các hướng khai thác</legend><div class="airport-form-grid"><label>Chiều dài đã đo (m)<input class="form-control" type="number" step="0.01" min="0.01" name="length_m" value="{{ old('length_m', $profile['length_m'] ?? '') }}">@include('m01.infra-error',['field'=>'length_m'])</label><label>Chiều rộng đã đo (m)<input class="form-control" type="number" step="0.01" min="0.01" name="width_m" value="{{ old('width_m', $profile['width_m'] ?? '') }}">@include('m01.infra-error',['field'=>'width_m'])</label></div><label class="mt-3">Định danh hướng đã xác nhận (mỗi dòng một hướng)<textarea class="form-control" name="direction_text" rows="3">{{ old('direction_text', implode("\n", $directions)) }}</textarea>@include('m01.infra-error',['field'=>'directions'])</label><label>Giới hạn được ghi nhận<textarea class="form-control" name="limitations" maxlength="4000">{{ old('limitations', $profile['limitations'] ?? '') }}</textarea>@include('m01.infra-error',['field'=>'limitations'])</label></fieldset>
@elseif($type['code'] === 'STAND')
<label>Thông tin tương thích đã khai báo<textarea class="form-control" name="compatibility_notes" maxlength="4000">{{ old('compatibility_notes', $profile['compatibility_notes'] ?? '') }}</textarea>@include('m01.infra-error',['field'=>'compatibility_notes'])</label>
@elseif($type['code'] === 'JET_BRIDGE')
@include('m01.infrastructure-bridge-links')
<label>Mã tài sản<input class="form-control" name="asset_reference" maxlength="120" value="{{ old('asset_reference', $profile['asset_reference'] ?? '') }}">@include('m01.infra-error',['field'=>'asset_reference'])</label>

@endif
<label>Tài liệu hoặc người cung cấp<input class="form-control" name="source_reference" maxlength="500" value="{{ old('source_reference') }}"><small class="subtle">Chỉ nhập thông tin đã được đơn vị quản lý cung cấp.</small>@include('m01.infra-error',['field'=>'source_reference'])</label>
@if($record)<label>Lý do đề nghị sửa<textarea class="form-control" name="reason" required minlength="5" maxlength="255">{{ old('reason') }}</textarea>@include('m01.infra-error',['field'=>'reason'])</label>@endif
