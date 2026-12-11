{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 30/10/2026.
Module: Module 1 – Quản lý cốt lõi/Khai thác.
Chức năng: Hiển thị tổng quan điều hành theo vai trò nhân viên.
--}}@extends('layouts.app')
@section('title', 'Tổng quan điều hành · Airline Smart')
@push('styles')
<link rel="stylesheet" href="/dashboard.css">
@endpush
@section('content')
<div class="overview">
    <header class="overview-header">
        <div>
            <span class="eyebrow">TRUNG TÂM ĐIỀU HÀNH</span>
            <h1>Bảng điều khiển tổng quan</h1>
            <p class="subtle">Nắm bắt tình hình, theo dõi tiến độ và ưu tiên công việc cần xử lý.</p>
        </div>
        <div class="overview-date"><strong>{{ $updatedAt->format('d/m/Y') }} <span>· Giờ Việt Nam</span></strong><small>Dữ liệu tại {{ $updatedAt->format('H:i') }} · <a href="/staff">Làm mới ↻</a></small></div>
    </header>
    <div class="overview-scope"><span><i aria-hidden="true"></i> {{ auth()->user()->airport_code ?: 'Toàn hệ thống' }}</span><span>{{ \App\Support\Ui::role(auth()->user()->role) }}</span></div>

    @if(count($metrics))
    <section class="overview-metrics" aria-label="Chỉ số tổng quan">
        @foreach($metrics as $metric)
            <a class="overview-metric tone-{{ $metric['tone'] }}" href="{{ $metric['url'] }}">
                <span class="overview-metric-label">{{ $metric['label'] }} <span aria-hidden="true">↗</span></span>
                <strong>{{ number_format($metric['value'], 0, ',', '.') }}</strong>
                <small>{{ $metric['note'] }}</small>
            </a>
        @endforeach
    </section>
    @endif

    <div class="overview-columns">
        <div class="overview-primary">
            @if($canViewOperations)
                <section class="overview-panel">
                    <div class="overview-panel-heading"><div><h2>Nhịp khai thác trong ngày</h2><p>Số chuyến theo giờ khởi hành kế hoạch · UTC+7</p></div><span class="overview-tag">Hôm nay</span></div>
                    @php($maxVolume = max(1, max(array_column($volume, 'count'))))
                    @if($statusCounts->sum())
                        <div class="overview-chart" role="img" aria-label="Phân bố chuyến bay theo khung giờ: {{ collect($volume)->map(fn ($bucket) => $bucket['label'].': '.$bucket['count'].' chuyến')->implode('; ') }}">
                            @foreach($volume as $bucket)
                                <div class="overview-chart-column"><strong>{{ $bucket['count'] }}</strong><div class="overview-chart-track"><svg viewBox="0 0 80 150" preserveAspectRatio="none" aria-hidden="true"><rect x="16" y="{{ 150 - $bucket['count'] / $maxVolume * 150 }}" width="48" height="{{ $bucket['count'] / $maxVolume * 150 }}" rx="4" /></svg></div><span>{{ $bucket['label'] }}</span></div>
                            @endforeach
                        </div>
                    @else
                        <div class="overview-empty"><strong>Chưa có chuyến bay đã công bố hôm nay</strong><p>Biểu đồ sẽ hiển thị khi có lịch khai thác trong ngày.</p></div>
                    @endif
                </section>
                <section class="overview-panel">
                    <div class="overview-panel-heading"><div><h2>Chuyến bay sắp khởi hành</h2><p>Tối đa 6 chuyến tiếp theo trong hôm nay</p></div><a href="/workspace/operations/flights">Xem tất cả ↗</a></div>
                    @if($upcoming->isNotEmpty())
                        <div class="overview-table-wrap"><table class="overview-table"><thead><tr><th>Chuyến bay</th><th>Hành trình</th><th>Khởi hành</th><th>Cửa</th><th>Trạng thái</th></tr></thead><tbody>
                            @foreach($upcoming as $flight)
                                <tr><td><a href="/workspace/operations/flights/{{ $flight->id }}"><strong>{{ $flight->number }}</strong></a></td><td>{{ $flight->origin }} <span class="subtle">→</span> {{ $flight->destination }}</td><td><strong>{{ \App\Support\Ui::date($flight->departure, 'H:i') }}</strong></td><td>{{ $flight->gate ?: '—' }}</td><td><span class="overview-status status-{{ strtolower($flight->status) }}">{{ \App\Support\Ui::label($flight->status) }}</span></td></tr>
                            @endforeach
                        </tbody></table></div>
                    @else
                        <div class="overview-empty"><strong>Không có chuyến sắp khởi hành</strong><p>Không còn chuyến phù hợp trong lịch đã công bố hôm nay.</p></div>
                    @endif
                </section>
            @else
                <section class="overview-panel">
                    <div class="overview-panel-heading"><div><h2>Tổng hợp nghiệp vụ</h2><p>Dữ liệu hiện tại trong phạm vi được phân quyền</p></div></div>
                    @forelse($kpis as $label => $value)
                        <a class="overview-summary-row" href="{{ $kpiLinks[$label] }}"><span>{{ $label }}</span><strong>{{ $value }} <span aria-hidden="true">↗</span></strong></a>
                    @empty
                        <div class="overview-empty"><strong>Chưa có chỉ số tổng hợp cho vai trò này</strong><p>Mở nghiệp vụ bên dưới để xem và xử lý công việc được phân công.</p></div>
                    @endforelse
                </section>
            @endif
        </div>
        <aside class="overview-secondary" aria-label="Tình trạng và việc cần xử lý">
            <section class="overview-panel overview-queue">
                <div class="overview-panel-heading"><div><h2>Cần xử lý</h2><p>Hồ sơ chờ duyệt · mọi ngày</p></div><span class="overview-count">{{ $queueTotal }}</span></div>
                @forelse($queue as $item)
                    <a class="overview-queue-row" href="{{ $item['url'] }}"><span class="overview-queue-dot {{ $item['count'] ? 'has-pending' : '' }}" aria-hidden="true"></span><span>{{ $item['label'] }}</span><strong>{{ $item['count'] }}</strong><span aria-hidden="true">›</span></a>
                @empty
                    <div class="overview-empty"><strong>Không có nhóm phê duyệt cho vai trò này</strong><p>Xem các công việc được phân công trong trang nghiệp vụ.</p></div>
                @endforelse
                @if(count($queue) && !$queueTotal)<p class="overview-queue-note">Đã xử lý hết các hồ sơ chờ duyệt.</p>@endif
            </section>
            @if($canViewOperations)
                <section class="overview-panel">
                    <div class="overview-panel-heading"><div><h2>Trạng thái chuyến bay</h2><p>Chuyến đã công bố trong hôm nay</p></div></div>
                    <div class="overview-status-total"><strong>{{ $statusCounts->sum() }}</strong><span>tổng chuyến bay</span></div>
                    @if($statusCounts->sum())
                        @php($segmentOffset = 0)
                        <svg class="overview-status-bar" viewBox="0 0 100 9" preserveAspectRatio="none" aria-hidden="true">
                            @foreach($statusCounts as $status => $count)
                                <rect class="segment-{{ strtolower($status) }}" x="{{ $segmentOffset }}" y="0" width="{{ $count / $statusCounts->sum() * 100 }}" height="9" />
                                @php($segmentOffset += $count / $statusCounts->sum() * 100)
                            @endforeach
                        </svg>
                        <div class="overview-status-list">@foreach($statusCounts as $status => $count)<div><span><i class="segment-{{ strtolower($status) }}" aria-hidden="true"></i>{{ \App\Support\Ui::label($status) }}</span><strong>{{ $count }}</strong></div>@endforeach</div>
                    @else
                        <p class="overview-no-status">Chưa có dữ liệu trạng thái trong ngày.</p>
                    @endif
                </section>
            @endif
            <a class="overview-notifications" href="/workspace/notifications"><span><strong>Thông báo của bạn</strong><small>Xem cập nhật và thông tin liên quan</small></span><span aria-hidden="true">↗</span></a>
        </aside>
    </div>
    @if(\App\Modules\Shared\Access::allows(auth()->user(), 'data_admin'))
        <section class="overview-network" aria-label="Quy mô mạng bay">
            <strong>Quy mô mạng bay</strong>
            @foreach(['Sân bay', 'Đường bay', 'Kế hoạch lịch bay'] as $label)
                @if(isset($kpis[$label]))<a href="{{ $kpiLinks[$label] }}"><strong>{{ $kpis[$label] }}</strong> {{ $label }} <span aria-hidden="true">↗</span></a>@endif
            @endforeach
        </section>
    @endif
    <section class="overview-panel overview-shortcuts" aria-label="Truy cập nhanh">
        <div class="overview-panel-heading"><div><h2>Truy cập nhanh</h2><p>Mở các nghiệp vụ được phân quyền</p></div></div>
        <div class="overview-shortcut-list">
            @foreach($tiles as $tile)<a href="{{ $tile['url'] }}">{{ $tile['title'] }} <span aria-hidden="true">↗</span></a>@endforeach
            @if(auth()->user()->role === 'admin')<a href="/admin/users">Quản lý tài khoản <span aria-hidden="true">↗</span></a>@endif
        </div>
    </section>
    <p class="overview-footnote">Số liệu được tổng hợp khi tải trang · Theo phạm vi {{ auth()->user()->airport_code ?: 'toàn hệ thống' }} · <a href="/staff">Cập nhật dữ liệu</a></p>
</div>
@endsection
