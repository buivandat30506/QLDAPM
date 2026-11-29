/**
 * Người phụ trách: Phan Ngọc Vinh.
 * Ngày thực hiện: 09/11/2026.
 * Module: Dùng chung – Nền tảng/Tài khoản/Tích hợp.
 * Chức năng: Đồng bộ mã giao diện và Bootstrap sang thư mục public.
 */
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const files = [
  ['frontend/app.css', 'backend/public/app.css'],
  ['frontend/app.js', 'backend/public/app.js'],
  ['frontend/m02.css', 'backend/public/m02.css'],
  ['frontend/m02.js', 'backend/public/m02.js'],
  ['frontend/modules.css', 'backend/public/modules.css'],
  ['frontend/modules.js', 'backend/public/modules.js'],
  ['node_modules/bootstrap/dist/css/bootstrap.min.css', 'backend/public/bootstrap.min.css'],
];

for (const [source, destination] of files) {
  const sourcePath = resolve(root, source);
  const destinationPath = resolve(root, destination);
  mkdirSync(dirname(destinationPath), { recursive: true });
  // Dùng đọc và ghi thông thường để tương thích thư mục gắn từ Docker Desktop khi thiếu copy_file_range.
  writeFileSync(destinationPath, readFileSync(sourcePath));
  console.log('Synced', source, '->', destination);
}
