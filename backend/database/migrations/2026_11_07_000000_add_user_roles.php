<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 10/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Lưu các vai trò được gán cho tài khoản.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Lưu các vai trò được gán cho tài khoản.
    public function up(): void
    {
        Schema::create('user_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 40);
            $table->string('airport_code', 3)->nullable();
            $table->boolean('scope_all')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'role']);
            $table->index(['role', 'airport_code', 'scope_all']);
        });

        foreach (DB::table('users')->select(['id', 'role', 'airport_code'])->cursor() as $user) {
            DB::table('user_roles')->insert([
                'user_id' => $user->id,
                'role' => $user->role,
                'airport_code' => $user->airport_code,
                'scope_all' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    // Hoàn tác thay đổi cấu trúc dữ liệu khi đủ điều kiện.
    public function down(): void
    {
        Schema::dropIfExists('user_roles');
    }
};
