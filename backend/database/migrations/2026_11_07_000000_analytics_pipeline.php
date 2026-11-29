<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 07/11/2026.
 * Module: Phụ thuộc Analytics – chưa đồng nhất POC AI của nhóm.
 * Chức năng: Lưu bản ghi dữ liệu phục vụ phân tích.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Lưu bản ghi dữ liệu phục vụ phân tích.
    public function up(): void
    {
        $db = Schema::connection('mysql');
        if (! $db->hasTable('analytics_dataset_records')) {
            $db->create('analytics_dataset_records', function (Blueprint $t) {
                $t->id();
                $t->foreignId('dataset_id')->constrained('analytics_datasets')->cascadeOnDelete();
                $t->string('event_key', 120);
                $t->json('payload');
                $t->string('status', 20)->default('RAW');
                $t->text('quality_errors')->nullable();
                $t->dateTime('cleaned_at')->nullable();
                $t->timestamps();
                $t->unique(['dataset_id', 'event_key']);
                $t->index(['dataset_id', 'status']);
            });
        }
    }

    // Hoàn tác thay đổi cấu trúc dữ liệu khi đủ điều kiện.
    public function down(): void
    {
        Schema::connection('mysql')->dropIfExists('analytics_dataset_records');
    }
};
