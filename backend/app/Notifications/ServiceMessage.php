<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 06/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Gửi thông báo nghiệp vụ qua queue email.
 */

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ServiceMessage extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public $tries = 5;

    // Lưu tiêu đề và nội dung thông báo dịch vụ.
    public function __construct(public string $title, public string $body)
    {
        $this->onConnection('database')->onQueue('mail');
    }

    // Chọn kênh gửi thông báo được lớp hỗ trợ.
    public function via($notifiable): array
    {
        return ['mail'];
    }

    // Trả các khoảng chờ thử lại cho job gửi thông báo.
    public function backoff(): array
    {
        return [10, 60, 180, 300];
    }

    // Tạo email thông báo dịch vụ cho người nhận.
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->title)->greeting('Xin chào '.($notifiable->name ?? 'bạn'))->line($this->body)->action('Xem thông báo', url('/workspace/notifications'));
    }
}
