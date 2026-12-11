{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 06/11/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị bảng danh sách hành khách lên tàu.
--}}<div class="table-responsive"><table class="table"><thead><tr><th>Mã vé</th><th>Hành khách</th><th>Ghế</th><th>Hạng vé</th><th>Trạng thái</th></tr></thead><tbody>@forelse($entries as $entry)<tr><td>{{ $entry['reference'] }}</td><td>{{ $entry['name'] }}</td><td>{{ $entry['seat'] ?? '—' }}</td><td>{{ $entry['fare_class'] }}</td><td>{{ $ui::label($entry['status']) }}</td></tr>@empty<tr><td colspan="5">Chưa có hành khách trong danh sách.</td></tr>@endforelse</tbody></table></div>
