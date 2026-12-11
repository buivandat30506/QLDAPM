<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 30/10/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Lưu đề nghị thay đổi dữ liệu danh mục.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Lưu đề nghị thay đổi dữ liệu danh mục.
    public function up(): void
    {
        Schema::connection('ops')->create('master_changes', function (Blueprint $t) {
            $t->id();
            $t->string('entity');
            $t->string('record_id');
            $t->json('before_data');
            $t->json('after_data');
            $t->string('reason');
            $t->string('status')->default('PENDING');
            $t->unsignedBigInteger('created_by');
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });
    }

    // Hoàn tác thay đổi cấu trúc dữ liệu khi đủ điều kiện.
    public function down(): void
    {
        Schema::connection('ops')->dropIfExists('master_changes');
    }
};
