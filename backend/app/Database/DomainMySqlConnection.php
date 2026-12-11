<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 11/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Giữ connection logic và ánh xạ tên bảng vật lý trong database chung.
 */

namespace App\Database;

use App\Support\DomainTableNames;
use Illuminate\Database\MySqlConnection;

/** Logical module connections share one schema, retaining separate event journals. */
class DomainMySqlConnection extends MySqlConnection
{
    // Phân giải tên bảng logic sang tên bảng vật lý của connection.
    public function physicalTable(string $table): string
    {
        return DomainTableNames::resolve($table, $this->getConfig('table_aliases') ?? []);
    }

    // Khởi tạo query builder với bảng đã được ánh xạ theo miền.
    public function table($table, $as = null)
    {
        return parent::table(is_string($table) ? $this->physicalTable($table) : $table, $as);
    }

    // Trả schema builder tùy biến để giữ ánh xạ bảng khi chạy migration.
    public function getSchemaBuilder()
    {
        if (is_null($this->schemaGrammar)) $this->useDefaultSchemaGrammar();

        return new DomainMySqlBuilder($this);
    }
}
