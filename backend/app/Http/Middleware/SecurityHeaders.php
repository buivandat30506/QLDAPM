<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 30/10/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Bổ sung các HTTP header bảo vệ cho response.
 */

namespace App\Http\Middleware;

class SecurityHeaders
{
    // Thêm các tiêu đề HTTP giúp bảo vệ ứng dụng.
    public function handle($request, \Closure $next)
    {
        $response = $next($request);
        foreach (['X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => 'DENY', 'Referrer-Policy' => 'same-origin', 'Cache-Control' => 'no-store',
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'"] as $key => $value) {
            $response->headers->set($key, $value);
        }

        return $response;
    }
}
