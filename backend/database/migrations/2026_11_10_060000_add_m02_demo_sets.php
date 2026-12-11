<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 13/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Lưu thông tin và tiến độ các kịch bản demo lịch bay.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Lưu thông tin và tiến độ các kịch bản trình diễn lịch bay.
    public function up(): void
    {
        Schema::connection('ops')->create('m02_demo_sets', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->date('starts_on');
            $t->string('status', 20);
            $t->json('actors');
            $t->longText('manifest');
            $t->timestamps();
        });
    }

    // Hoàn tác thay đổi cấu trúc dữ liệu khi đủ điều kiện.
    public function down(): void
    {
        if (DB::connection('ops')->table('m02_demo_sets')->exists()) {
            throw new RuntimeException('Keep M02 scenario provenance.');
        }Schema::connection('ops')->drop('m02_demo_sets');
    }
};
