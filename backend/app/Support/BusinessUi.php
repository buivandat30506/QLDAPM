<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 06/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Chuyển trạng thái nghiệp vụ tài chính thành nhãn hiển thị.
 */

namespace App\Support;

final class BusinessUi
{
    // Đổi trạng thái tài chính thành nhãn hiển thị.
    public static function status(string $value): string
    {
        return ['READY' => 'Khớp, chờ xác nhận', 'SETTLED' => 'Đã xác nhận thu', 'UNMATCHED' => 'Chưa tìm thấy mã đặt chỗ', 'AMBIGUOUS' => 'Có nhiều yêu cầu cùng mã', 'UNDERPAID' => 'Thiếu tiền', 'OVERPAID' => 'Thừa tiền', 'DUPLICATE_PAYMENT' => 'Đã nhận một khoản khác', 'DUPLICATE_TRANSACTION' => 'Mã giao dịch đã dùng', 'APPLIED' => 'Đã cập nhật', 'AUTO' => 'Theo lịch', 'OPEN' => 'Đang mở', 'CLOSED' => 'Đã khóa', 'LOW' => 'Thấp', 'NORMAL' => 'Thông thường', 'HIGH' => 'Cao', 'URGENT' => 'Khẩn cấp'][$value] ?? Ui::label($value);
    }
}
