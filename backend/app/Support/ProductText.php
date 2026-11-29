<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 11/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Chuẩn hóa nội dung lý do, người thao tác và trạng thái để hiển thị.
 */

namespace App\Support;

final class ProductText
{
    // Chuẩn hóa lý do khai thác thành lời hiển thị phù hợp.
    public static function operationalReason(?string $value): string
    {
        return match ($value) {
            'Chậm chuyến mô phỏng do thời tiết tại sân bay đến' => 'Thời tiết bất lợi tại sân bay đến.',
            'Thời tiết bất lợi giả lập để kiểm thử phê duyệt gián đoạn' => 'Thời tiết bất lợi ảnh hưởng đến khai thác chuyến bay.',
            'Hủy chuyến mô phỏng để kiểm tra thông báo và hoàn tiền' => 'Chưa ghi nhận nguyên nhân.',
            default => self::reason($value),
        };
    }

    // Tạo nhãn người thao tác theo tên, vai trò và sân bay.
    public static function operationalActor(string $name, string $role, ?string $airport): string
    {
        $fixtureNames = ['Tài khoản thử nghiệm '.$role, 'Nhân viên thử nghiệm '.$role.' '.$airport, 'Người duyệt độc lập '.$role];
        if (in_array($name, $fixtureNames, true)) {
            return Ui::role($role).($airport ? ' · '.$airport : '');
        }

        return $name;
    }

    // Chọn nhãn phê duyệt từ trạng thái được cung cấp.
    public static function approvalStatus(?string $status): string
    {
        return $status === 'APPROVED' ? 'Đã phê duyệt' : Ui::label($status);
    }

    // Chuẩn hóa lời giải thích/lý do nghiệp vụ để hiển thị.
    public static function reason(?string $value): string
    {
        // Giữ nguyên ghi chú và nhật ký đã lưu, chỉ đổi lời hiển thị của các nhãn thiết lập đã biết.
        return match ($value) {
            'Phân bổ cửa cho lịch thử nghiệm' => 'Phân bổ cổng lên máy bay',
            'Phân bổ quầy thủ tục thử nghiệm' => 'Phân bổ quầy làm thủ tục',
            'Phân bổ vị trí đỗ thử nghiệm' => 'Phân bổ vị trí đỗ máy bay',
            'Cập nhật danh mục thử nghiệm, cần người phê duyệt độc lập' => 'Cập nhật danh mục, cần người phê duyệt độc lập',
            default => $value ?? '',
        };
    }
}
