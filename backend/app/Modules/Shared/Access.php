<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 07/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Kiểm soát vai trò và phạm vi sân bay của người thao tác.
 */

namespace App\Modules\Shared;

use App\Models\User;

final class Access
{
    const ROLES = ['passenger', 'airport_agent', 'finance', 'admin', 'data_admin', 'operations', 'ops_manager', 'fleet_manager', 'maintenance', 'crew_scheduler', 'ground_agent', 'customer_service', 'analyst', 'integration_admin', 'auditor'];

    const SCOPED = ['airport_agent', 'operations', 'ops_manager', 'ground_agent', 'integration_admin'];

    // Xác định người dùng có thuộc tập vai trò được phép hay không.
    public static function allows(User $u, string ...$roles): bool
    {
        if ($u->role === 'admin') {
            return ! $roles || count(array_filter($roles, fn (string $role) => $role !== 'passenger')) > 0;
        }

        return in_array($u->role, $roles, true);
    }

    // Kiểm tra tài khoản có vai trò quản trị.
    public static function isAdmin(User $u): bool
    {
        return $u->role === 'admin';
    }

    // Dừng thao tác bằng 403 khi người dùng không có vai trò được yêu cầu.
    public static function role(User $u, string ...$roles): void
    {
        abort_unless(self::allows($u, ...$roles), 403, 'Không đủ thẩm quyền.');
    }

    // Giới hạn người dùng thuộc nhóm scoped vào sân bay đã phân công.
    public static function airport(User $u, string $code): void
    {
        if (in_array($u->role, self::SCOPED, true)) {
            abort_unless($u->airport_code === $code, 403, 'Ngoài sân bay được phân công.');
        }
    }
}
