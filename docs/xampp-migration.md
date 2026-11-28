# Chạy bằng XAMPP, không cần Docker

> Đây là báo cáo lần chuyển Docker → XAMPP. Sau đó đã gộp thành **một database `airline`** theo yêu cầu mới. Cấu hình và hướng dẫn đang dùng: [single-database.md](single-database.md).

Ngày chuyển đổi: 14/11/2026. MySQL trong XAMPP tại `E:\xampp` thực tế là MariaDB 10.11.16, cổng 3306. PHP XAMPP là 8.5.12; không dùng PHP 8.3 của Laragon vì Composer yêu cầu PHP >= 8.4.1.

## Khởi động hằng ngày

1. Mở XAMPP Control Panel, bật **MySQL**.
2. Tại thư mục dự án chạy:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\xampp.ps1 start
```

Mở http://localhost:8000. Script chạy web, worker nghiệp vụ và worker email bằng PHP XAMPP, ở nền. Không cần Apache để chạy web cổng 8000. Bật thêm Apache nếu muốn mở http://localhost/phpmyadmin để xem database.

```powershell
powershell -ExecutionPolicy Bypass -File scripts\xampp.ps1 status
powershell -ExecutionPolicy Bypass -File scripts\xampp.ps1 stop
```

Lệnh stop chỉ dừng các tiến trình PHP do script tạo, kiểm tra PID, đường dẫn PHP và thời điểm khởi động; MySQL XAMPP vẫn chạy. Chạy start nhiều lần không tạo worker trùng. Nếu XAMPP nằm ở chỗ khác, thêm `-Xampp 'D:\xampp'` cho cả start/status/stop.

## Mô hình lưu trữ

| Kết nối Laravel | Database XAMPP | Chức năng |
|---|---|---|
| `ops` | `airline_ops` | Sân bay, hạ tầng, lịch bay, tàu bay, tổ bay |
| `mysql` | `airline_commerce` | Người dùng, đặt chỗ, vé, hành lý, hàng đợi |
| `finance` | `airline_finance` | Thanh toán, hoàn tiền, sổ cái |

Cả ba kết nối dùng `127.0.0.1:3306`, tài khoản root local hiện không có mật khẩu. Credential nằm trong `backend/.env`, không đưa vào Git. Tách ba database để tránh gộp nhầm các bảng cùng tên như `outbox`, `inbox`, `audit_logs`. Kết nối dùng UTC giống nguồn Docker; giao diện tiếp tục định dạng thời gian theo ứng dụng.

Các biến cấu hình chính: `DB_DATABASE`, `DB1_DATABASE`, `DB3_DATABASE`, `DB_HOST`, `DB1_HOST`, `DB3_HOST`, `DB_USERNAME`, `DB_PASSWORD`, `DB_TOPOLOGY=single-server`. Readiness kiểm tra ba vùng dữ liệu riêng trên cùng server; không còn bắt buộc ba server UUID MySQL. Các lệnh pruning/rollback lịch sử vẫn giữ guard cũ để không thể xóa nhầm database XAMPP.

## Dữ liệu đã chuyển và kiểm chứng

Nguồn đang dùng: database `airline_core_20261113` trên từng container `airline-db1-1`, `airline-db2-1`, `airline-db3-1`.

| Database | Số bảng | Bản ghi gốc | Sau bổ sung mẫu |
|---|---:|---:|---:|
| `airline_ops` | 40 | 17.550 | 17.558 |
| `airline_commerce` | 37 | 80.626 | 80.649 |
| `airline_finance` | 7 | 62.444 | 62.444 |
| Tổng | 84 | 160.620 | 160.651 |

Trước bổ sung: cả 84 bảng khớp số bản ghi và SHA-256 nội dung từng bảng sau chuẩn hóa JSON và đọc timestamp bằng UTC. Có 23 bảng vốn trống tại nguồn. Đã bổ sung bộ mẫu `xampp-migration-samples-v1` để **84/84 bảng đều có dữ liệu**. Không có bảng gốc nào bị bỏ hoặc tạo lại bằng migrate:fresh.

Bộ mẫu thêm 31 bản ghi, có manifest tại `airline_ops.demo_installations`: tài khoản `xampp.sample@airline.invalid` bị khóa, tàu bay `XAMPP-SAMPLE` ngừng sử dụng, chuyến bay lịch sử `XAMPP-SAMPLE`, đặt chỗ đã hủy, yêu cầu đã kết thúc/từ chối, mã xác thực đã hết hạn và session không đăng nhập. Bảng `failed_jobs` có một bản ghi ví dụ được ghi rõ trong exception, không phải lỗi vận hành. Job mẫu dùng lớp không làm gì và queue riêng `xampp-sample-only`; worker thông thường chỉ xử lý queue mail. Các bảng tạm như jobs, cache, sessions có thể trống trở lại theo vòng đời bình thường; không duy trì dữ liệu giả bằng tác vụ nền.

Đã kiểm tra 69 ràng buộc khóa ngoại và tham chiếu inventory → flights, không có bản ghi mồ côi. Readiness, trang chủ, đăng nhập và CSS trả HTTP 200; readiness trả JSON `status=ok`. Bốn kiểm thử readiness qua PHPUnit thành công, 13 assertions. Không chạy bộ Feature test có truncate vào database làm việc.

## Sao lưu và khôi phục

Thư mục backup local, được Git ignore:

```text
backups/xampp-migration-20261114-091358/
```

- `backend.env.before`: cấu hình trước chuyển đổi, có secret, chỉ giữ local.
- `db1-all-user-databases.sql`, `db2-all-user-databases.sql`, `db3-all-user-databases.sql`: toàn bộ schema người dùng trên ba server Docker, gồm bản gốc và các bản lịch sử/test; không sao chép tài khoản hệ thống MySQL.
- `airline_ops.sql`, `airline_commerce.sql`, `airline_finance.sql`: bản dữ liệu đang dùng trước bổ sung mẫu, đã chuyển collation để tương thích MariaDB.
- `airline_*-with-samples.sql`: bản sau bổ sung mẫu, đủ dữ liệu cho mọi bảng.
- `source-counts-hashes.json`, `xampp-counts-hashes.json`, `verification.json`: chứng cứ đối chiếu trước bổ sung.
- `final-verification.json`: số bản ghi từng bảng và kết quả khóa ngoại sau bổ sung.

Container và volume Docker vẫn được giữ nguyên nhưng đều đã dừng. Chạy ứng dụng hiện tại không cần mở Docker Desktop. Không chạy lại các script Docker cũ (`demo.py`, `local-fast.py`, `setup.ps1`) với `.env` XAMPP.

Muốn khôi phục SQL, dừng runtime trước, tạo **database mới** rồi dùng XAMPP Shell nhập SQL vào database tương ứng và đổi biến cấu hình. Không nhập dump đè lên dữ liệu đang làm việc. Các file `dbN-all-user-databases.sql` chứa CREATE DATABASE/USE theo tên nguồn; chỉ phục hồi vào server riêng khi cần truy xuất lịch sử.

## Email và kiểm tra

Mailpit Docker đã dừng. `MAIL_MAILER=log` ghi email local vào `backend/storage/logs/laravel.log`; có thể đọc OTP tại đây. Không có giao diện Mailpit cổng 8025 trong runtime mới. Để gửi email thật, cấu hình SMTP riêng và đặt lại `MAIL_MAILER=smtp`. Giữ nguyên cấu hình thanh toán mock và APP_KEY cũ.

```powershell
# Kiểm tra kết nối thực tế
Invoke-RestMethod http://localhost:8000/health/ready

# Kiểm tra mọi bảng có dữ liệu + khóa ngoại (chỉ đọc)
cd backend
E:\xampp\php\php.exe tools\verify-xampp.php

# Kiểm thử readiness bằng mock, không sửa dữ liệu
E:\xampp\php\php.exe vendor\phpunit\phpunit\phpunit tests\Unit\DatabaseTopologyTest.php
```

Log runtime: `backend/storage/logs/xampp-web*.log`, `xampp-worker*.log`, `xampp-mail-worker*.log`. Dừng/chạy lại runtime sau khi thay đổi `.env`.

Script `scripts/migrate-xampp.py` là công cụ chuyển lần đầu: dừng writer, sao lưu, từ chối ghi đè database đích đã tồn tại, so sánh dữ liệu trước khi chuyển hẳn. Không cần chạy lại trên máy này. `tools/xampp-sample-data.php` chỉ cho phép ba schema XAMPP local và bỏ qua khi manifest đã tồn tại.
