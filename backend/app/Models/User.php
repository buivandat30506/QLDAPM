<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 30/10/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Mô hình tài khoản, cast dữ liệu và gửi thông báo xác minh/đặt lại mật khẩu.
 */

namespace App\Models;

use App\Modules\Customer\EmailVerification;
use App\Notifications\ResetPassword;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    // Phát hành thông báo xác minh email qua dịch vụ của ứng dụng.
    public function sendEmailVerificationNotification(): void
    {
        app(EmailVerification::class)->issue($this);
    }

    // Gửi thông báo đặt lại mật khẩu dùng token được cung cấp.
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPassword($token));
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'passenger'];

    /**
     * Các thuộc tính được phép gán dữ liệu hàng loạt.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * Các thuộc tính cần ẩn khi chuyển dữ liệu tài khoản sang mảng hoặc JSON.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Quy định cách chuyển đổi dữ liệu và băm mật khẩu tài khoản.
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'disabled_at' => 'datetime',
            'must_change_password' => 'boolean',
        ];
    }
}
