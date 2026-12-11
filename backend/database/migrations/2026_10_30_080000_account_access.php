<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 30/10/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Bổ sung trạng thái khóa tài khoản và yêu cầu đổi mật khẩu.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Bổ sung trạng thái khóa tài khoản và yêu cầu đổi mật khẩu.
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('disabled_at')->nullable();
            $t->boolean('must_change_password')->default(false);
        });
    }

    // Hoàn tác thay đổi cấu trúc dữ liệu khi đủ điều kiện.
    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['disabled_at', 'must_change_password']));
    }
};
