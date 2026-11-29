{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 12/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị các trường nhập thông tin chuyến bay.
--}}@php($current=$flight??null)
<label>Tàu bay<select name="aircraft_id" required><option value="">Chọn tàu bay</option>@foreach($aircraft as $a)<option value="{{ $a->id }}" @selected(old('aircraft_id',$current->aircraft_id??null)==$a->id)>{{ $a->registration }} · {{ $a->type }} · {{ $a->status==='AVAILABLE'?'Khả dụng':'Chưa khả dụng' }}</option>@endforeach</select></label>
<label>Cổng tại sân bay đi<select name="gate" required data-plan-gate><option value="">Chọn cổng</option>@foreach($gates as $g)<option value="{{ $g->code }}" data-airport="{{ $g->airport_code }}" @selected(old('gate',$current->gate??null)===$g->code&&(!$current||$current->origin===$g->airport_code))>{{ $g->airport_code }} · {{ $g->code }}</option>@endforeach</select></label>
<label>Khởi hành tại sân bay đi <small data-origin-zone>{{ $current->origin_zone??'Chọn đường bay để xem múi giờ' }}</small><input type="datetime-local" name="departure" required value="{{ old('departure',$current?\Carbon\Carbon::parse($current->departure,'UTC')->setTimezone($current->origin_zone)->format('Y-m-d\TH:i'):'') }}"></label>
<label>Đến tại sân bay đến <small data-destination-zone>{{ $current->destination_zone??'Chọn đường bay để xem múi giờ' }}</small><input type="datetime-local" name="arrival" required value="{{ old('arrival',$current?\Carbon\Carbon::parse($current->arrival,'UTC')->setTimezone($current->destination_zone)->format('Y-m-d\TH:i'):'') }}"></label>
<label>Giá bán (VND)<input type="number" name="sale_price" min="1000" max="100000000" required value="{{ old('sale_price',$current->sale_price??'') }}"></label>
