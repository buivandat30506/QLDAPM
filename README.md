# Airline Smart

Hệ thống quản lý hàng không với khu vực khách hàng, bàn làm việc nhân viên và quản trị tài khoản. PHP 8.4+, Laravel 12, Blade/Bootstrap và một database `airline` trên MySQL/MariaDB của XAMPP.

Phạm vi hiện tại tập trung **M01–M03, Dashboard và Đặt chuyến đi**. Các màn hình ngoài phạm vi hiển thị trạng thái giới hạn; các dịch vụ phụ thuộc vẫn được giữ theo luồng khả dụng. [Quy tắc phạm vi hiện hành](backend/app/Support/ReleaseScope.php) và [phân loại dữ liệu cốt lõi/phụ thuộc](backend/app/Support/ScopeData.php) là mã tham chiếu, không phải báo cáo kiểm thử đầy đủ 20 phân hệ.

Bộ local dùng một database `airline`; bản chuyển đổi ngày 14/11/2026 ghi nhận 84 bảng sau tinh gọn. Đây là số liệu lịch sử, không phải kiểm kê mới. Xem [mô hình lưu trữ, ánh xạ bảng và cách khôi phục](docs/single-database.md).

Để chuẩn bị demo, đối chiếu các luồng và vai trò ở phần dưới với [định nghĩa route](backend/routes/web.php) và [màn hình](backend/resources/views). Chỉ trình bày chức năng khả dụng; danh mục 20 phân hệ là định hướng thiết kế.

Khách hàng đăng nhập được đưa đến **Trang chủ** (`/home`); nếu đang đặt vé dở, đăng nhập quay lại bước đó. Trang chủ lấy thông tin theo tài khoản hiện hành. [Xử lý trang chủ](backend/app/Http/Controllers/HomeController.php) là nguồn tham chiếu; không dẫn tới bộ ảnh thiết kế chưa có trong gói.

Trang **Đặt chuyến đi** (`/flights`) hỗ trợ tìm và lọc chuyến theo [logic tìm chuyến](backend/app/Modules/Flights/FlightSearch.php). Luồng Một chiều/Khứ hồi đi qua chọn chuyến, thông tin hành khách/liên hệ và thanh toán; xem [xử lý hành trình](backend/app/Http/Controllers/TripController.php). Đây là tham chiếu triển khai, không phải tài liệu đặc tả hoặc chứng nhận đã kiểm thử mọi tổ hợp bộ lọc.

Mỗi lần đặt chỉ dành cho **1 hành khách**, thanh toán cho hành trình; vé/ghế/QR gắn với từng chuyến. PNR cũ được giữ theo dữ liệu hiện có. [Xử lý đặt chỗ](backend/app/Http/Controllers/ReservationController.php) và [cấu hình khoang khách](backend/app/Http/Controllers/CabinController.php) là mã tham chiếu; một số màn hình quản trị độc lập vẫn chịu giới hạn phạm vi.

## Khách hàng và nhân viên

Các nhóm chức năng dưới đây mô tả vai trò và luồng liên quan. Sự tồn tại của route/dịch vụ không chứng nhận toàn bộ màn hình đã mở; cần đối chiếu [middleware giới hạn phạm vi](backend/app/Http/Middleware/EnforceReleaseScope.php) trước khi đưa vào kịch bản demo hoặc nghiệm thu.

- **Khách hàng:** đăng ký/xác minh email, tìm chuyến, đặt hành trình, thanh toán mô phỏng, xem vé, chọn ghế/check-in và QR trong luồng khả dụng.
- **Nhân viên sân bay:** chỉ demo các màn hình và thao tác đã được mở theo vai trò. Boarding nhân viên, danh sách lên tàu và quản trị hành lý độc lập không được mặc định là phạm vi nghiệm thu BTL.
- **Khai thác:** danh mục sân bay/đường bay/tài nguyên, lập lịch, công bố và cập nhật trạng thái chuyến theo quyền; dữ liệu tổ bay/đội tàu/dịch vụ là phụ thuộc của luồng đang dùng.
- **Tài chính:** callback thanh toán và phát hành vé phục vụ luồng đặt chuyến. Màn hình đối soát doanh thu độc lập đang giới hạn; không cam kết một quy trình đối soát đầy đủ chỉ từ sự tồn tại của bảng dữ liệu.
- **Quản trị:** xác thực, tài khoản, quyền và cấu hình theo các màn hình khả dụng; không suy từ vai trò admin rằng mọi phân hệ đều được mở.

Giao diện dùng trạng thái và tên nghiệp vụ tiếng Việt. Các mã kỹ thuật và số module không nằm trong luồng sử dụng thông thường. Bản local mở VNPay/MoMo Mock và ngân hàng giả để kiểm thử; chế độ thử nghiệm chỉ được ghi tại bước thanh toán. Mock bị chặn trong production.

Gói nguồn hiện không kèm bộ ảnh `docs/screenshots`; minh chứng của các lần kiểm thử nằm trong bộ hồ sơ QA đi kèm, với Run ID và định danh nguồn riêng.

## Cài đặt lần đầu

Cần XAMPP với PHP 8.4.1 trở lên, Composer 2 và Node.js kèm npm. Các lệnh dưới đây dùng XAMPP tại `C:\xampp`.

Tại thư mục chứa `package.json`, cài thư viện và tạo tài sản giao diện.

```powershell
npm ci --omit=dev
npm run assets

$env:Path = "C:\xampp\php;$env:Path"
Set-Location backend
if (!(Test-Path .env)) { Copy-Item .env.example .env }
composer install --no-dev
```

Bật MySQL trong XAMPP, tạo database trống `airline` và điền thông tin kết nối vào `backend/.env`. Từ thư mục `backend`, tạo khóa riêng và khởi tạo schema cho lần cài mới.

```powershell
php artisan key:generate
php artisan migrate --seed
php artisan airline:user admin@airline.test --role=admin
Set-Location ..
```

Lệnh tạo quản trị viên sẽ hỏi mật khẩu. Nếu đã có bản sao dữ liệu của nhóm, khôi phục vào một database riêng theo [hướng dẫn database chung](docs/single-database.md) và dùng khóa ứng dụng tương ứng nếu bản sao có dữ liệu cần giải mã. Database mới chỉ có cấu trúc và dữ liệu nền, chưa có lịch bay vận hành.

## Khởi động hằng ngày

1. Mở XAMPP Control Panel, bật **MySQL**.
2. Tại thư mục dự án chạy:

```powershell
npm run dev
```

Mở http://localhost:8000. Script chạy web, worker nghiệp vụ và worker email bằng PHP XAMPP, ở nền. Không cần Apache để chạy web cổng 8000. Bật thêm Apache nếu muốn mở http://localhost/phpmyadmin để xem database.

```powershell
npm run dev:status
npm run dev:stop
```

Lệnh `npm run dev:stop` dừng các tiến trình PHP do script quản lý. MySQL vẫn chạy. Nếu XAMPP nằm ở nơi khác, thay đường dẫn `C:\xampp` trong các lệnh `dev`, `dev:status` và `dev:stop` của `package.json`.


[Database chung airline: cấu hình, tên bảng và sao lưu](docs/single-database.md)

## Khởi tạo người quản trị và dữ liệu kinh doanh

Lệnh [tạo dữ liệu chuyến bay mô phỏng](backend/app/Console/Commands/DemoFlights.php) là công cụ chuẩn bị fixture, không phải bước khởi động hằng ngày. Không tự chạy lệnh bổ sung dữ liệu trên database đang làm việc.

Sau đó đăng nhập, tạo tài khoản nhân viên trong **Quản lý tài khoản**. Các vai trò và sân bay được chọn từ danh sách; nhân viên đổi mật khẩu tạm thời khi đăng nhập lần đầu. Khách hàng tự đăng ký tài khoản, không tự cấp quyền nhân viên.

Quản lý danh mục tạo sân bay, đường bay và tài nguyên. Đội tàu thêm tàu, điều phối thêm phi công/tiếp viên có giấy phép và năng định phù hợp. Nhân viên khai thác lập lịch, tổ bay phân công, quản lý khác người lập duyệt công bố. Sau xác nhận, chuyến mới xuất hiện cho khách đặt vé. Không tạo dữ liệu chuyến bay giả để lấp màn hình trống.

## Email, thu và hoàn tiền

Runtime XAMPP ghi email đăng ký/OTP/khôi phục mật khẩu vào `backend/storage/logs/laravel.log` bằng `MAIL_MAILER=log`. VNPay/MoMo Mock không gọi cổng ngoài. Có thể cấu hình SMTP thật khi cần gửi email. Trang **Email & thanh toán** dành cho quản trị viên cho biết dịch vụ nào đã có cấu hình. Xem [hướng dẫn database chung](docs/single-database.md).

Chuyển khoản chỉ xuất vé sau khi tài chính đối chiếu sao kê. VNPay/MoMo chỉ xác nhận bằng IPN đã kiểm tra chữ ký/số tiền. Hoàn tiền thật qua chuyển khoản ngân hàng: tài chính phê duyệt và người khác xác nhận chi; chưa có hoàn tự động vào ví/thẻ. Worker ghi nhận từng bước, thử lại khi mất kết nối và chống xử lý trùng.

## Kiểm tra kết nối

```powershell
Invoke-RestMethod http://localhost:8000/health/ready
```

Ứng dụng trả về `status: ok` khi kết nối và schema đáp ứng yêu cầu khởi động. Bộ kiểm thử, công cụ nội bộ và bản sao cơ sở dữ liệu được nhóm lưu riêng. Xem [chi tiết cấu hình và khôi phục](docs/single-database.md).

[Bootstrap ứng dụng](backend/bootstrap/app.php) · [Migration/schema](backend/database/migrations) · [Kiểm soát quyền](backend/app/Modules/Shared/Access.php) · [Route HTTP/API](backend/routes/web.php) · [Phạm vi màn hình](backend/app/Support/ReleaseScope.php).
