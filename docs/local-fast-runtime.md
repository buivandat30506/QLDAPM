# Chạy local nhanh trên Windows / Docker

Khởi động từ thư mục dự án:

```powershell
python scripts/local-fast.py
```

Script giữ mã nguồn trong `backend/`, bật OPcache với kiểm tra thay đổi mỗi request,
và sao chép thư viện Composer sang volume Linux `airline_local-vendor`.
Lần đầu cần chuẩn bị bản sao thư viện. Các database và dữ liệu nghiệp vụ giữ nguyên.
Bản sao runtime bỏ metadata Git, test của thư viện và reparse point mà Windows
không đọc được; thư viện gốc không bị sửa. Test của ứng dụng trong `backend/tests`
vẫn giữ nguyên.

Khởi động lại bằng lệnh trên hoặc dùng cấu hình đã chuẩn bị:

```powershell
docker compose --env-file backend/.env -f compose.yaml -f compose.local-fast.yaml up -d app worker mail-worker
```

Sau khi cập nhật thư viện trong `backend/vendor`, chạy lại script. Nếu sửa trực tiếp
một file thư viện, dùng `python scripts/local-fast.py --refresh` để buộc sao chép lại.
PHP và Blade của ứng dụng vẫn nhận thay đổi trực tiếp. Sửa `.env` cần restart app/worker.
Chế độ này dùng bản sao thư viện; khi cài thêm package, cập nhật bản gốc trong
`backend/vendor` trước rồi đồng bộ bằng script.

Quay về cách chạy với thư viện trên ổ Windows:

```powershell
docker compose --env-file backend/.env -f compose.yaml up -d app worker mail-worker
```

Đo trên Chrome đã cài sẵn:

```powershell
node scripts/check-local-performance.cjs
```

Kết quả được lưu riêng tại
`backend/storage/app/private/performance/local-fast-browser.json` (không chứa cookie/mật khẩu).
Script dùng tài khoản admin demo hiện có, đọc 7 trang, mỗi trang 3 lần,
kiểm tra HTTP 200, chuyển hướng và lỗi JavaScript. Có thể chỉ định Chrome qua
`CHROMIUM_PATH`, địa chỉ web qua `LOCAL_BASE_URL`.

## Kết quả đo ngày 14/11/2026

Chrome thật, 3 lượt truy cập liên tiếp mỗi trang, tổng cộng 21 lượt.
Tất cả trả HTTP 200, không chuyển hướng ngoài dự kiến, không có lỗi JavaScript,
HTTP 5xx hoặc ảnh eager bị hỏng. Số dưới đây là thời gian load toàn trang,
không phải chỉ thời gian phản hồi backend.

| Trang | Lượt 1 (ms) | Lượt 2 (ms) | Lượt 3 (ms) |
|---|---:|---:|---:|
| Đăng nhập | 1469 | 393 | 413 |
| Đặt chuyến đi | 1283 | 1097 | 805 |
| Dashboard | 1388 | 1091 | 886 |
| Danh sách sân bay | 1755 | 1696 | 1303 |
| Chi tiết sân bay HAN | 1498 | 1280 | 1428 |
| Lập lịch | 1944 | 987 | 1360 |
| Theo dõi chuyến bay | 1277 | 927 | 858 |

Trước thay đổi, curl đo TTFB `/login` là 15.522 ms. Khi chỉ bật OPcache nhưng
chưa chuyển vendor sang Linux, TTFB đăng nhập sau làm nóng vẫn 4.725–5.027 ms,
trang đặt chuyến đi 5.704–5.936 ms. Sau khi dùng volume Linux, Chrome đo TTFB
đăng nhập lần 2/3 là 309/289 ms. Các phép đo khác công cụ/lượt nên không dùng
để suy ra một hệ số tăng tốc cố định; bảng trên phản ánh các lượt local đã kiểm tra.

Đã chạy lại script khởi động: nhận đúng fingerprint và dùng lại cache trong khoảng
4 giây, không sao chép lại thư viện. Đã kiểm tra sửa PHP có hiệu lực mà không
restart server. Router local cũng đã sửa để trả nội dung file tĩnh đúng cách.
