<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 06/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Bổ sung trạng thái hiệu lực của sân bay.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Bổ sung trạng thái hiệu lực của sân bay.
    public function up(): void
    {
        $ops = Schema::connection('ops');
        if ($ops->hasTable('airports') && ! $ops->hasColumn('airports', 'active')) {
            $ops->table('airports', fn (Blueprint $t) => $t->boolean('active')->default(true)->index());
        }
    }

    // Hoàn tác thay đổi cấu trúc dữ liệu khi đủ điều kiện.
    public function down(): void
    {
        $ops = Schema::connection('ops');
        if ($ops->hasTable('airports') && $ops->hasColumn('airports', 'active')) {
            $ops->table('airports', fn (Blueprint $t) => $t->dropColumn('active'));
        }
    }
};
