<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 30/10/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Đăng ký connection tùy biến và khởi tạo cấu hình tích hợp ứng dụng.
 */

namespace App\Providers;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // Đăng ký connection MySQL tùy biến để ánh xạ tên bảng theo miền.
    public function register(): void
    {
        \Illuminate\Database\Connection::resolverFor('mysql', function ($pdo, $database, $prefix, $config) {
            return new \App\Database\DomainMySqlConnection($pdo, $database, $prefix, $config);
        });
    }

    // Thiết lập các tích hợp và xử lý sự kiện khi ứng dụng khởi động.
    public function boot(): void
    {
        TrustProxies::at(config('app.trusted_proxies', []));
        URL::forceRootUrl(config('app.url'));
        if (parse_url(config('app.url'), PHP_URL_SCHEME) === 'https') {
            URL::forceScheme('https');
        }
    }
}
