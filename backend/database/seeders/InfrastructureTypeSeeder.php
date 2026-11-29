<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 13/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Chuẩn bị dữ liệu nền/demo cho infrastructure_types.
 */

namespace Database\Seeders;

use App\Support\InfrastructureCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InfrastructureTypeSeeder extends Seeder
{
    // Nạp danh mục loại hạ tầng mặc định.
    public function run(): void
    {
        if (! Schema::connection('ops')->hasTable('infrastructure_types')) {
            return;
        }
        // Chỉ nạp dữ liệu tham chiếu; bước chuyển đổi có kiểm tra an toàn sẽ bỏ dữ liệu đã ngừng dùng.
        foreach (InfrastructureCatalog::types() as $type) {
            DB::connection('ops')->table('infrastructure_types')->updateOrInsert(['code' => $type['code']], $type);
        }
    }
}
