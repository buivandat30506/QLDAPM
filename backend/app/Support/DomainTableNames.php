<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 11/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Phân giải tên bảng logic và alias theo connection miền.
 */

namespace App\Support;

final class DomainTableNames
{
    // Trả danh sách alias bảng theo miền khi dùng database chung.
    public static function aliases(string $node): array
    {
        if (! in_array($node, ['ops', 'finance'], true)) return [];

        return array_combine(['audit_logs', 'inbox', 'outbox'], ["{$node}_audit_logs", "{$node}_inbox", "{$node}_outbox"]);
    }

    // Ánh xạ tên bảng logic sang tên bảng vật lý theo miền.
    public static function resolve(string $table, array $aliases): string
    {
        $parts = preg_split('/\s+as\s+/i', $table, 2);

        return ($aliases[$parts[0]] ?? $parts[0]).(isset($parts[1]) ? ' as '.$parts[1] : '');
    }
}
