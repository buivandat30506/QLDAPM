<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 30/10/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Ghi nhật ký thay đổi theo actor, đối tượng và miền dữ liệu.
 */

namespace App\Modules\Shared;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Audit
{
    // Ghi nhật ký người thao tác, đối tượng và dữ liệu trước sau thay đổi.
    public static function record(string $action, string $id, ?string $before, ?string $after, ?int $actor = null, string $node = 'mysql', ?string $correlation = null): void
    {
        DB::connection($node)->table('audit_logs')->insert([
            'actor_id' => $actor, 'action' => $action, 'object_id' => $id, 'before_state' => $before, 'after_state' => $after,
            'correlation_id' => $correlation ?? (string) Str::uuid(), 'created_at' => now(),
        ]);
    }
}
