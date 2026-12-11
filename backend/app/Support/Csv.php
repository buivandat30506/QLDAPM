<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 06/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Trả tệp CSV qua response stream với nội dung do caller cung cấp.
 */

namespace App\Support;

final class Csv
{
    // Tạo tệp CSV tải xuống từ tiêu đề và các dòng dữ liệu được cung cấp.
    public static function download(string $name, array $header, iterable $rows)
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $write = function (array $row) use ($out) {
                fputcsv($out, array_map(fn ($value) => is_string($value) && preg_match('/^[=+@\-\t\r]/', $value) ? "'".$value : $value, $row), ',', '"', '');
            };
            $write($header);
            foreach ($rows as $row) {
                $write($row);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=utf-8', 'Cache-Control' => 'no-store']);
    }
}
