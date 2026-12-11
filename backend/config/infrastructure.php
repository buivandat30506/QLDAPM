<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 10/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Cờ cho phép fixture hạ tầng local.
 */

return ['local_fixtures_enabled' => (bool) env('AIRLINE_INFRASTRUCTURE_FIXTURES', false)];
