<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 30/10/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Chuẩn hóa email đặt lại mật khẩu và chính sách gửi lại.
 */

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;

class ResetPassword extends \Illuminate\Auth\Notifications\ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public $tries = 5;

    // Lưu mã đặt lại mật khẩu cho thông báo gửi khách hàng.
    public function __construct($token)
    {
        parent::__construct($token);
        $this->onConnection('database')->onQueue('mail');
    }

    // Trả các khoảng chờ thử lại cho job gửi thông báo.
    public function backoff(): array
    {
        return [10, 60, 180, 300];
    }

    // Tạo email hướng dẫn đặt lại mật khẩu.
    public function toMail($notifiable)
    {
        return parent::toMail($notifiable)->subject('Đặt lại mật khẩu Airline Smart');
    }
}
