<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 10/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Bổ sung trạng thái vận hành và thời điểm cập nhật sân bay.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Bổ sung trạng thái vận hành và thời điểm cập nhật sân bay.
    public function up(): void
    {
        Schema::connection('ops')->table('airports', function (Blueprint $table) {
            $table->string('operational_status', 20)->nullable()->index();
            $table->string('operational_status_note', 500)->nullable();
            // Tài khoản thuộc miền đặt chỗ; không tạo khóa ngoại xuyên miền.
            $table->unsignedBigInteger('operational_status_updated_by')->nullable();
            $table->timestamp('operational_status_updated_at')->nullable();
        });
    }

    // Hoàn tác thay đổi cấu trúc dữ liệu khi đủ điều kiện.
    public function down(): void
    {
        Schema::connection('ops')->table('airports', function (Blueprint $table) {
            $table->dropColumn(['operational_status', 'operational_status_note', 'operational_status_updated_by', 'operational_status_updated_at']);
        });
    }
};
