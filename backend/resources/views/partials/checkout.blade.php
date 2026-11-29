{{--
Người phụ trách: Phan Ngọc Vinh.
Ngày thực hiện: 06/11/2026.
Module: Module 2 – Hành khách/Booking/Vé và phụ thuộc.
Chức năng: Hiển thị phương thức và hướng dẫn thanh toán.
--}}@if($checkout && $checkout->status==='READY')
@if($checkout->method==='BANK')
@php($bank=json_decode($checkout->bank_details,true))
@php($bankQr=app(\App\Modules\Finance\BankTransferQr::class)->svg($bank, (int)$booking->amount, $checkout->mode))
@if($bankQr)<figure class="bank-qr-container"><div class="bank-transfer-qr" data-bank-transfer-qr role="img" aria-label="Mã VietQR chuyển khoản ngân hàng">{!! $bankQr !!}</div><figcaption class="subtle">Quét bằng ứng dụng ngân hàng. Kiểm tra người nhận, số tiền và nội dung trước khi chuyển.</figcaption></figure>@endif
<h3>Chuyển khoản ngân hàng</h3><dl class="checkout-details"><dt>Ngân hàng</dt><dd>{{ $bank['name'] }}</dd><dt>Số tài khoản</dt><dd><strong>{{ $bank['account_number'] }}</strong></dd><dt>Chủ tài khoản</dt><dd>{{ $bank['account_name'] }}</dd><dt>Số tiền</dt><dd>{{ $ui::money($booking->amount) }}</dd><dt>Nội dung chuyển khoản</dt><dd><strong>{{ $bank['content'] }}</strong></dd></dl>

<p class="subtle">Chuyển đúng số tiền và nội dung. Vé được xuất sau khi tài chính đối chiếu khoản tiền nhận được.</p>
@if(!$checkout->reported_at)<form method="post" action="/journeys/{{ $booking->id }}/transfer-report">@csrf<label class="form-label" for="transfer-reference">Mã giao dịch chuyển khoản của bạn</label><input class="form-control mb-3" id="transfer-reference" name="reference" minlength="6" maxlength="120" required><button class="btn btn-primary">Tôi đã chuyển khoản</button></form>@else<p class="alert alert-info">Đã nhận thông tin chuyển khoản. Đang chờ tài chính xác nhận.</p>@endif
@elseif($checkout->pay_url)<p class="alert alert-info">Tiếp tục thanh toán tại {{ $checkout->method==='VNPAY'?'VNPay':'MoMo' }}. Vé được xuất sau khi cổng thanh toán xác nhận kết quả.</p><a class="btn btn-primary mb-3" href="{{ $checkout->pay_url }}" rel="noreferrer">Thanh toán qua {{ $checkout->method==='VNPAY'?'VNPay':'MoMo' }}</a>@endif
@else<p class="alert alert-info">Đang chuẩn bị thanh toán. Vui lòng cập nhật trạng thái sau ít phút. Chỗ của bạn đang được giữ trong khi chờ kết quả.</p>@endif
