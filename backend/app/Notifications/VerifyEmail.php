<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 30/10/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Gửi email xác minh tài khoản cùng mã xác minh.
 */

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;

class VerifyEmail extends \Illuminate\Auth\Notifications\VerifyEmail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public $tries = 5;

    // Lưu mã xác minh và thời hạn dùng trong thông báo email.
    public function __construct(public string $code)
    {
        $this->onConnection('database')->onQueue('mail');
    }

    // Tạo email xác minh địa chỉ của người dùng.
    public function toMail($notifiable)
    {
        return parent::toMail($notifiable)->subject('Xác minh tài khoản Airline Smart')->line('Mã xác minh của bạn: '.$this->code)->line('Mã có hiệu lực trong 10 phút. Không chia sẻ mã này cho người khác.');
    }

    // Trả các khoảng chờ thử lại cho job gửi thông báo.
    public function backoff(): array
    {
        return [10, 60, 180, 300];
    }
}
