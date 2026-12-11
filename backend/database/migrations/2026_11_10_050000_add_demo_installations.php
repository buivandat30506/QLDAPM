<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 10/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Lưu dấu vết cài đặt các bộ dữ liệu demo.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Lưu dấu vết cài đặt các bộ dữ liệu trình diễn.
    public function up(): void
    {
        Schema::connection('ops')->create('demo_installations', function (Blueprint $t) {
            $t->string('id', 60)->primary();
            $t->uuid('run_id')->unique();
            $t->string('status', 20);
            $t->json('summary')->nullable();
            $t->timestamps();
        });
    }

    // Hoàn tác thay đổi cấu trúc dữ liệu khi đủ điều kiện.
    public function down(): void
    {
        if (DB::connection('ops')->table('demo_installations')->exists()) {
            throw new RuntimeException('Demo installation provenance must be preserved.');
        }
        Schema::connection('ops')->drop('demo_installations');
    }
};
