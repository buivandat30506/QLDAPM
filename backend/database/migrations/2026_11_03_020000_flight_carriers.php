<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 06/11/2026.
 * Module: Module 2 – Hành khách/Booking/Vé và phụ thuộc.
 * Chức năng: Bổ sung thông tin hãng bay và nguồn chuyến demo.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Bổ sung thông tin hãng bay và nguồn chuyến trình diễn.
    public function up(): void
    {
        Schema::connection('ops')->table('flights', function (Blueprint $t) {
            $t->string('carrier_code', 2)->default('AS');
            $t->string('demo_source', 30)->nullable()->index();
            $t->index(['carrier_code', 'departure']);
        });
    }

    // Hoàn tác thay đổi cấu trúc dữ liệu khi đủ điều kiện.
    public function down(): void
    {
        Schema::connection('ops')->table('flights', function (Blueprint $t) {
            $t->dropIndex(['carrier_code', 'departure']);
            $t->dropIndex(['demo_source']);
            $t->dropColumn(['carrier_code', 'demo_source']);
        });
    }
};
