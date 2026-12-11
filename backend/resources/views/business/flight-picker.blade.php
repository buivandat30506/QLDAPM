{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 06/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị lựa chọn chuyến bay thay thế.
--}}<section class="card-surface business-card"><form method="get" class="business-inline"><label>Chuyến bay<select class="form-select" name="flight">@foreach($flights as $f)<option value="{{ $f->id }}" @selected($flight?->id===$f->id)>{{ $ui::flight($f) }} · {{ $ui::label($f->status) }}</option>@endforeach</select></label><button class="btn btn-outline-primary">Xem chuyến</button></form>@if($flights->isEmpty())<p class="subtle">Chưa có chuyến bay trong sân bay được phân công.</p>@endif</section>
