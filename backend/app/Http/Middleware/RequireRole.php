<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 07/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Kiểm tra quyền vai trò trước khi tiếp tục request.
 */

namespace App\Http\Middleware;

use App\Modules\Shared\Access;
use Closure;
use Illuminate\Http\Request;

class RequireRole
{
    // Kiểm tra vai trò của người dùng trước khi xử lý yêu cầu.
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        abort_unless($request->user() && Access::allows($request->user(), ...$roles), 403, 'Không đủ thẩm quyền.');

        return $next($request);
    }
}
