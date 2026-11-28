# Một database airline trên XAMPP

Từ 14/11/2026, ứng dụng dùng duy nhất database **`airline`** tại `127.0.0.1:3306` của XAMPP. Không cần Docker. Chọn `airline` trong phpMyAdmin để xem và làm việc với toàn bộ dữ liệu.

## Khởi động

Bật **MySQL** trong XAMPP, tại thư mục dự án chạy:

```powershell
powershell -ExecutionPolicy Bypass -File scripts\xampp.ps1 start
```

Mở http://localhost:8000. Dùng `status` hoặc `stop` thay cho `start` để kiểm tra hoặc dừng các tiến trình PHP. Apache chỉ cần bật nếu muốn xem http://localhost/phpmyadmin. PHP đang dùng là `E:\xampp\php\php.exe` (8.5.12).

## Cấu hình và cách làm việc về sau

`backend/.env` chỉ cần một bộ thông tin kết nối:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=airline
DB_USERNAME=root
DB_PASSWORD=
DB_TOPOLOGY=single-database
```

Không cần `DB1_DATABASE`, `DB3_DATABASE`, `DB1_HOST`, `DB3_HOST`. Kết nối mặc định `DB::table(...)` truy cập mọi bảng trong `airline`. Các tên kết nối `ops`, `mysql`, `finance` trong mã cũ chỉ còn dùng để phân biệt module, cùng trỏ về `airline` và giữ hành vi transaction riêng như trước. Không còn truy cập ba database dự phòng.

Các bảng nghiệp vụ giữ nguyên tên: `airports`, `airport_infrastructure`, `flights`, `aircraft`, `users`, `bookings`, `tickets`, `payments`, `refunds`, v.v. Chỉ sáu bảng trùng tên được đổi tên:

| Nguồn cũ | Tên bảng trong airline |
|---|---|
| `airline_ops.audit_logs` | `ops_audit_logs` |
| `airline_ops.inbox` | `ops_inbox` |
| `airline_ops.outbox` | `ops_outbox` |
| `airline_finance.audit_logs` | `finance_audit_logs` |
| `airline_finance.inbox` | `finance_inbox` |
| `airline_finance.outbox` | `finance_outbox` |

Ba bảng thương mại vẫn là `audit_logs`, `inbox`, `outbox`. Giữ riêng các lịch sử và hàng đợi này tránh trùng ID, mất nhật ký hoặc xử lý nhầm sự kiện.

`DomainMySqlConnection` và `DomainMySqlBuilder` ánh xạ ba tên bảng kỹ thuật theo từng module cho Query Builder và Schema Builder. Ví dụ `DB::connection('ops')->table('audit_logs')` đọc `airline.ops_audit_logs`; `DB::table('audit_logs')` đọc nhật ký thương mại. Truy vấn SQL trực tiếp và `DB::query()->from(...)` phải dùng **tên bảng vật lý** trong bảng trên. Với phần phát triển mới, có thể dùng kết nối mặc định và tên bảng vật lý; không cần mở database khác.

Migration mới dùng database chung. Migration cũ sử dụng Schema Builder qua từng module tiếp tục tạo/đổi bảng nhật ký đúng tên. Các lệnh cắt giảm/xóa dữ liệu lịch sử vẫn giữ guard cũ và không được dùng trên database chung. Không chạy lại `scripts/demo.py`, `local-fast.py`, `migrate-xampp.py` hoặc các script Docker để khởi động máy này.

## Kết quả chuyển đổi

- Sao lưu ba database trước khi gộp và giữ nguyên chúng trên XAMPP.
- Sao chép **84 bảng, 160.653 bản ghi** tại thời điểm gộp; 84/84 bảng có dữ liệu.
- Đối chiếu số bản ghi và SHA-256 toàn bộ nội dung từng bảng: khớp nguồn.
- Giữ tên cột, giá trị ID, chỉ mục, AUTO_INCREMENT và ràng buộc khóa ngoại; khóa ngoại đều tham chiếu bên trong `airline`.
- Kiểm tra 69 khóa ngoại, tham chiếu inventory → flights và readiness.
- HTTP 200 cho trang chủ, bàn làm việc, danh mục sân bay, lịch bay, điều hành chuyến bay và tài chính.
- 13 kiểm thử chuyên biệt đạt, 90 assertions: ánh xạ bảng, readiness, ghi nhật ký, thanh toán/phát hành vé, replay không nhân đôi giao dịch và rollback theo module.
- Chạy mới toàn bộ migration thành công trên database test tách biệt; không chạy migrate:fresh trên `airline`.

Kiểm thử mở rộng bằng hai bộ cũ `FlightResourceChangeTest` và `ReservationTest`: 25/32 ca đạt, còn 6 failure và 1 error. Các failure nằm tại endpoint trả 403 hoặc màn hình hồ sơ không còn hiển thị chi tiết; error gọi `FinanceService::reconcile()` không tồn tại trong mã hiện tại. Không thay đổi quyền truy cập hoặc khôi phục tính năng đã ngừng để xử lý các ca này. Log đầy đủ: `feature-tests.log` trong thư mục backup. Kết quả kiểm thử chuyên biệt nằm trong `unified-storage-tests.log`; kết quả migration thử nằm trong `fresh-test-migrations.log`. Database test tạm được dọn sau khi kiểm tra.

Bảng tạm như cache, jobs, sessions có thể được ứng dụng dọn theo vòng đời bình thường. Dữ liệu mẫu có đánh dấu từ lần chuyển XAMPP trước vẫn được giữ. 160.653 là số liệu tại thời điểm gộp, có thể thay đổi khi sử dụng.

## Bản sao và khôi phục

Thư mục local được Git ignore:

```text
backups/single-database-20261114-095622/
```

`airline.sql` là bản toàn bộ database mới. `airline_ops.sql`, `airline_commerce.sql`, `airline_finance.sql` là bản ba database ngay trước khi gộp. `backend.env.before` chứa cấu hình trước khi gộp và secret, chỉ giữ local.

`table-mapping.json` ghi nguồn/đích của 84 bảng. `source-counts-hashes.json` và `merged-counts-hashes.json` ghi chứng cứ đối chiếu nội dung. `summary.json`, `final-verification.json`, `http-checks.json` ghi kết quả kiểm tra.

Ba database `airline_ops`, `airline_commerce`, `airline_finance` hiện chỉ là bản dự phòng, không đồng bộ tiếp với `airline`. Không sửa dữ liệu ở đó khi làm việc hằng ngày. Không tự xóa chúng trong lần gộp này.

Để phục hồi SQL, dừng runtime, tạo database mới và nhập `airline.sql` vào đó bằng XAMPP Shell/phpMyAdmin; sau đó đổi `DB_DATABASE`, giữ `DB_TOPOLOGY=single-database` và khởi động lại. Không nhập dump đè lên dữ liệu đang làm việc. Muốn rollback về ba database cũ cần phục hồi cả `.env` cũ và chế độ `DB_TOPOLOGY=single-server`.

## Kiểm tra

```powershell
Invoke-RestMethod http://localhost:8000/health/ready
cd backend
E:\xampp\php\php.exe tools\verify-xampp.php
E:\xampp\php\php.exe vendor\phpunit\phpunit\phpunit tests\Unit\DatabaseTopologyTest.php tests\Unit\DomainStorageTest.php
```

Readiness yêu cầu ba kết nối cùng database và đầy đủ các bảng nghiệp vụ/nhật ký tương ứng. Unit test dùng mock/SQL compilation. Feature test được chặn nếu user hoặc database khác `airline_test`; phần dọn dữ liệu test làm một lần cho mỗi database vật lý và không áp dụng lại ánh xạ lên tên bảng vật lý.

Email/OTP local tiếp tục ghi vào `backend/storage/logs/laravel.log` bằng `MAIL_MAILER=log`. APP_KEY, tài khoản đăng nhập và cấu hình thanh toán hiện có được giữ nguyên.
