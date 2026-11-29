<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 10/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Ánh xạ tên bảng khi tạo blueprint và phân giải schema.
 */

namespace App\Database;

use Closure;
use Illuminate\Database\Schema\MySqlBuilder;

class DomainMySqlBuilder extends MySqlBuilder
{
    // Tạo blueprint bằng tên bảng vật lý đã ánh xạ cho connection.
    protected function createBlueprint($table, ?Closure $callback = null)
    {
        return parent::createBlueprint($this->connection->physicalTable($table), $callback);
    }

    // Tách schema/tên bảng và áp dụng alias miền cho bảng được truy vấn.
    public function parseSchemaAndTable($reference, $withDefaultSchema = null)
    {
        [$schema, $table] = parent::parseSchemaAndTable($reference, $withDefaultSchema);

        return [$schema, $this->connection->physicalTable($table)];
    }
}
