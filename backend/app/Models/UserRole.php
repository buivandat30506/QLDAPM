<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 10/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Mô hình phân vai trò và quan hệ tài khoản.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserRole extends Model
{
    protected $fillable = ['user_id', 'role', 'airport_code', 'scope_all'];

    protected $casts = ['scope_all' => 'boolean'];

    // Khai báo quan hệ giữa vai trò được gán và tài khoản.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
