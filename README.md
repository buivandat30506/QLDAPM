# Airline Smart

Hệ thống quản lý hàng không với khu vực khách hàng, bàn làm việc nhân viên và quản trị tài khoản. PHP 8.4+, Laravel 12, Blade/Bootstrap và một database `airline` trên MySQL/MariaDB của XAMPP.

Phạm vi hiện tại tập trung **M01–M03, Dashboard và Đặt chuyến đi**. Các màn hình quản trị độc lập ngoài phạm vi giữ điều hướng và hiển thị trạng thái rỗng; các phụ thuộc khai thác, đặt chỗ và thanh toán vẫn hoạt động. Xem [báo cáo phạm vi, dữ liệu bảo toàn và kiểm thử](docs/airline-smart-m01-m03-scope-reduction-report.md).

Bộ local hiện dùng schema core đã giảm từ 123 xuống 84 bảng; database gốc được giữ riêng để rollback. Xem [báo cáo tinh gọn Database, số liệu trước/sau và cách khôi phục](docs/airline-smart-database-core-pruning-report.md).

[Hướng dẫn trình bày giao diện và code](docs/feature-presentation.md): kịch bản demo 15–20 phút, các file/hàm cần mở, dữ liệu và bản đồ 20 phân hệ.

Khách hàng đăng nhập được đưa đến **Trang chủ** (`/home`): ảnh hàng không, lời chào, tìm chuyến nhanh, truy cập hành trình/thông báo/hỗ trợ, chuyến bay sắp tới và hướng dẫn đặt vé. Thống kê mạng bay lấy từ dữ liệu hiện có; thông tin chuyến đi chỉ hiển thị cho chủ tài khoản. [Ảnh và thiết kế trang chủ](docs/homepage-assets.md). Nếu đang đặt vé dở, đăng nhập sẽ quay lại bước đó.

Trang **Đặt chuyến đi** (`/`) có [bộ lọc tìm chuyến](docs/flight-search.md): khoảng giá, giờ đi/đến, khoảng thời gian quá cảnh và hành trình, hạng vé, loại tàu, điểm dừng và còn đủ chỗ. Luồng [đặt chuyến đi](docs/trip-booking.md) chỉ có **Một chiều / Khứ hồi**: bấm **Chọn** để xem hộp thông tin chuyến bay, tiếp tục chọn lượt về nếu khứ hồi, xem cả hai lượt rồi nhập thông tin hành khách/liên hệ trước thanh toán. Nhãn **Khứ hồi** nền vàng, hỗ trợ bay thẳng hoặc tối đa hai điểm dừng mỗi lượt.

Mỗi lần đặt chỉ dành cho **1 hành khách**, thanh toán một lần cho cả hành trình; có vé, ghế và QR riêng trên từng chuyến. API tạo mới cũng giới hạn một người. PNR nhiều khách đã tạo trước đây vẫn xem và xử lý theo dữ liệu cũ. [Cabin theo tàu bay và PNR](docs/reservations-and-cabins.md) tiếp tục được hỗ trợ. Không còn giao diện tự đặt nhiều chặng; dữ liệu đặt chỗ cũ được giữ nguyên.

## Khách hàng và nhân viên

Đã bổ sung [8 nhóm nghiệp vụ](docs/eight-business-features.md): sửa thông tin có duyệt, hành lý mua thêm, điều kiện đổi/hoàn, sao kê và điều chỉnh độc lập, báo cáo doanh thu, kiểm soát check-in/danh sách lên tàu, phân công hỗ trợ và phương án cho khách bị gián đoạn. Tài liệu có đường dẫn, vai trò và kịch bản kiểm tra.

- **Khách hàng:** đăng ký/xác minh email, tìm chuyến và hạng giá, đặt chỗ, thanh toán VNPay/MoMo/chuyển khoản, theo dõi vé, đổi/hoàn, chọn ghế/làm thủ tục, in vé và thẻ lên tàu, tra cứu hành lý, gửi yêu cầu và nhận thông báo.
- **Nhân viên sân bay:** tra cứu mã đặt chỗ/họ tên/email trong sân bay được phân công, làm thủ tục cho khách, in thẻ, quét QR qua máy quét hoặc camera trên trình duyệt hỗ trợ; xử lý và bàn giao hành lý.
- **Khai thác:** quản lý lịch, duyệt công bố, tổ bay, đội tàu, bảo dưỡng, nhiệm vụ mặt đất, phân bổ tài nguyên và xử lý chậm/hủy/đổi tàu có phê duyệt độc lập.
- **Tài chính:** đối chiếu chuyển khoản, xử lý yêu cầu đổi/hoàn, xác nhận chi hoàn độc lập, sổ thu/hoàn, sai lệch và khóa kỳ đối soát.
- **Quản trị:** tạo tài khoản nhân viên, phân vai trò/sân bay, bắt đổi mật khẩu tạm thời, tạm khóa/mở lại tài khoản, kiểm tra cấu hình dịch vụ và nhật ký.

Giao diện dùng trạng thái và tên nghiệp vụ tiếng Việt. Các mã kỹ thuật và số module không nằm trong luồng sử dụng thông thường. Bản local mở VNPay/MoMo Mock và ngân hàng giả để kiểm thử; chế độ thử nghiệm chỉ được ghi tại bước thanh toán. Mock bị chặn trong production.

[Ảnh bàn làm việc](docs/screenshots/staff-dashboard.png) · [Phục vụ hành khách](docs/screenshots/passenger-desk.png) · [Thẻ lên tàu](docs/screenshots/boarding-pass.png).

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


[Database chung airline: cấu hình, tên bảng và sao lưu](docs/single-database.md)

## Khởi tạo người quản trị và dữ liệu kinh doanh

Bộ [chuyến bay nhiều hãng](docs/multi-airline-demo.md) có 4 hãng, 6 sân bay, bay thẳng/1–2 điểm dừng và hai chiều. Bổ sung bằng `php artisan airline:demo-flights --days=14`; chạy lại giữ dữ liệu/vé hiện có. Giờ và giá là dữ liệu mô phỏng để test.

Bộ cài demo mặc định đã nối bộ dữ liệu đầy đủ (22 sân bay, đội tàu, tổ bay, lịch sử và 14 ngày lịch bay, hành khách, vé, hành lý, thanh toán, hồ sơ chờ duyệt) với bước chuẩn hóa/bổ sung 10 loại hạ tầng và dữ liệu M02. Xem [bản demo giữa các máy](docs/portable-demo.md). Lệnh legacy `airline:demo-data` vẫn giữ để tương thích; không cần tự chạy một chuỗi lệnh bổ sung khi cài bằng `scripts/demo.py`.

Bản local đã có quản trị viên đầu tiên với credential ngẫu nhiên trong `backend/.env` (`LOCAL_ADMIN_EMAIL`, `LOCAL_ADMIN_PASSWORD`). Đăng nhập và đổi mật khẩu tạm thời. Setup không đặt lại tài khoản đã tồn tại. Có thể chủ động khởi tạo tài khoản ngoài local bằng CLI `php artisan airline:user EMAIL --role=admin` với mật khẩu nhập ẩn.

Sau đó đăng nhập, tạo tài khoản nhân viên trong **Quản lý tài khoản**. Các vai trò và sân bay được chọn từ danh sách; nhân viên đổi mật khẩu tạm thời khi đăng nhập lần đầu. Khách hàng tự đăng ký tài khoản, không tự cấp quyền nhân viên.

Quản lý danh mục tạo sân bay, đường bay và tài nguyên. Đội tàu thêm tàu, điều phối thêm phi công/tiếp viên có giấy phép và năng định phù hợp. Nhân viên khai thác lập lịch, tổ bay phân công, quản lý khác người lập duyệt công bố. Sau xác nhận, chuyến mới xuất hiện cho khách đặt vé. Không tạo dữ liệu chuyến bay giả để lấp màn hình trống.

## Email, thu và hoàn tiền

Runtime XAMPP ghi email đăng ký/OTP/khôi phục mật khẩu vào `backend/storage/logs/laravel.log` bằng `MAIL_MAILER=log`. VNPay/MoMo Mock không gọi cổng ngoài. Có thể cấu hình SMTP thật khi cần gửi email. Trang **Email & thanh toán** dành cho quản trị viên cho biết dịch vụ nào đã có cấu hình. Xem [hướng dẫn database chung](docs/single-database.md).

Chuyển khoản chỉ xuất vé sau khi tài chính đối chiếu sao kê. VNPay/MoMo chỉ xác nhận bằng IPN đã kiểm tra chữ ký/số tiền. Hoàn tiền thật qua chuyển khoản ngân hàng: tài chính phê duyệt và người khác xác nhận chi; chưa có hoàn tự động vào ví/thẻ. Worker ghi nhận từng bước, thử lại khi mất kết nối và chống xử lý trùng.

## Kiểm thử và sao lưu

```powershell
cd backend
E:\xampp\php\php.exe tools\verify-xampp.php
E:\xampp\php\php.exe vendor\phpunit\phpunit\phpunit tests\Unit\DatabaseTopologyTest.php
```

Lệnh verify chỉ đọc dữ liệu, kiểm tra đủ bảng và khóa ngoại. Kiểm thử readiness dùng mock, không sửa database. Feature test chỉ chạy bằng user/database `airline_test`, không dùng database làm việc `airline`. Bản sao SQL mới và bằng chứng đối chiếu nằm trong `backups/single-database-20261114-095622/` (Git ignore). Xem [chi tiết cấu hình và khôi phục](docs/single-database.md).

[Kiểm chứng](docs/validation.md) · [Kiến trúc](docs/architecture.md) · [ERD](docs/erd.md) · [Phân quyền](docs/rbac-matrix.md) · [API](docs/api.md) · [Phạm vi/giới hạn](docs/implementation-progress.md).
