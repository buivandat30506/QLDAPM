<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 07/11/2026.
 * Module: Module 2 – Hành khách/Booking/Vé và phụ thuộc.
 * Chức năng: Tiếp nhận callback, yêu cầu thanh toán/chuyển khoản và thao tác hoàn tiền.
 */

namespace App\Http\Controllers;

use App\Modules\Finance\CheckoutService;
use App\Modules\Finance\FinanceService;
use App\Modules\Finance\GatewayPayments;
use App\Modules\Finance\OutboxRelay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class PaymentController extends Controller
{
    // Chuẩn bị danh sách chuyển khoản đang chờ tài chính kiểm tra.
    public function review(Request $r)
    {
        \App\Modules\Shared\Access::role($r->user(), 'finance');
        $transfers = DB::connection('finance')->table('checkout_intents')->where('method', 'BANK')->whereIn('status', ['PENDING', 'REPORTED'])->orderBy('created_at')->get();
        return view('payment-review', compact('transfers'));
    }

    // Tiếp nhận thông tin tài khoản nhận hoàn tiền theo luồng của hệ thống.
    public function destination(Request $r, string $id, FinanceService $service, OutboxRelay $relay)
    {
        $service->destination($r->user(), $id, $r->all());
        $relay->drain();

        return back()->with('message', 'Đã gửi tài khoản nhận hoàn tiền để tài chính kiểm tra.');
    }

    // Xác nhận chi hoàn tiền theo giao dịch và người có thẩm quyền.
    public function settleRefund(Request $r, FinanceService $service, OutboxRelay $relay)
    {
        $d = $r->validate(['refund_id' => 'required|integer', 'reference' => 'required|string|between:6,120']);
        $service->settleRefund($r->user(), (int) $d['refund_id'], $d['reference']);
        $relay->drain();

        return back()->with('message', 'Đã xác nhận chi hoàn tiền theo mã giao dịch.');
    }

    // Tiếp nhận khai báo chuyển khoản của khách hàng cho phiên thanh toán.
    public function report(Request $r, string $id, CheckoutService $service, OutboxRelay $relay)
    {
        $d = $r->validate(['reference' => 'required|string|between:6,120']);
        $service->report($r->user(), $id, $d['reference']);
        $relay->drain();

        return back()->with('message', 'Đã gửi thông tin chuyển khoản. Tài chính sẽ đối chiếu trước khi xuất vé.');
    }

    // Gửi quyết định xác nhận hoặc từ chối chuyển khoản.
    public function decide(Request $r, GatewayPayments $service, OutboxRelay $relay)
    {
        $d = $r->validate(['intent_id' => 'required|uuid', 'approve' => 'required|boolean', 'reference' => 'nullable|string|between:6,120']);
        $service->decideBank($r->user(), $d['intent_id'], (bool) $d['approve'], $d['reference'] ?? null);
        $relay->drain();
        $relay->drain();

        return back()->with('message', 'Đã ghi nhận kết quả đối chiếu chuyển khoản.');
    }

    // Xác thực/tiếp nhận thông báo kết quả thanh toán VNPay.
    public function vnpay(Request $r, GatewayPayments $service, OutboxRelay $relay)
    {
        try {
            $payload = [];
            parse_str($r->server('QUERY_STRING', ''), $payload);
            $service->vnpay($payload);

            return response()->json(['RspCode' => '00', 'Message' => 'Confirm Success']);
        } catch (HttpExceptionInterface $e) {
            return response()->json(['RspCode' => match ($e->getStatusCode()) {
                403 => '97',404 => '01',422 => '04',409 => '02',default => '99'
            }, 'Message' => 'Unable to confirm']);
        }
    }

    // Xác thực/tiếp nhận thông báo kết quả thanh toán MoMo.
    public function momo(Request $r, GatewayPayments $service, OutboxRelay $relay)
    {
        $payload = json_decode($r->getContent(), true, 32);
        abort_unless(is_array($payload) && json_last_error() === JSON_ERROR_NONE, 422, 'Thông báo thanh toán không hợp lệ.');
        $service->momo($payload);

        return response()->noContent();
    }

    // Xử lý lượt quay về từ cổng thanh toán và điều hướng tới giao dịch liên quan.
    public function returned(Request $r, string $provider)
    {
        $r->validate(['vnp_TxnRef' => 'nullable|uuid', 'orderId' => 'nullable|uuid']);
        $intent = $provider === 'vnpay' ? $r->query('vnp_TxnRef') : $r->query('orderId');
        $s = DB::table('checkout_sessions as c')->join('bookings as b', 'b.id', '=', 'c.booking_id')->where('c.intent_id', $intent)->where('b.user_id', $r->user()->id)->select('b.id', 'b.reservation_id', 'b.reservation_initial')->first() ?? abort(404);

        return redirect($s->reservation_initial && $s->reservation_id ? '/reservations/'.$s->reservation_id : '/journeys/'.$s->id)->with('message', 'Đang kiểm tra kết quả thanh toán. Vé được xuất sau khi có xác nhận từ cổng thanh toán.');
    }
}
