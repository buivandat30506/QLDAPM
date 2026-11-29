<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 02/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Cấu hình điều kiện dữ liệu mẫu và khởi tạo quản trị local.
 */

return ['sample_data' => (bool) env('AIRLINE_SAMPLE_DATA', false), 'bootstrap_admin' => (bool) env('AIRLINE_BOOTSTRAP_ADMIN', false), 'admin_email' => env('LOCAL_ADMIN_EMAIL'), 'admin_password' => env('LOCAL_ADMIN_PASSWORD'), 'demo_password' => env('LOCAL_DEMO_PASSWORD')];
