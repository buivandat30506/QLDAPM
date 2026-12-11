<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 06/11/2026.
 * Module: Module 2 – Hành khách/Booking/Vé và phụ thuộc.
 * Chức năng: Lưu thông tin liên hệ và giấy tờ hành khách của hành trình.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Lưu thông tin liên hệ và giấy tờ hành khách của hành trình.
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $t) {
            $t->unsignedTinyInteger('outbound_count')->nullable();
            $t->text('contact_details')->nullable();
        });
        Schema::table('reservation_passengers', fn (Blueprint $t) => $t->text('details')->nullable());
    }

    // Chặn hoàn tác để bảo toàn dữ liệu hành khách đã lưu.
    public function down(): void
    {
        throw new RuntimeException('Export trip contact/passenger details before rolling back.');
    }
};
