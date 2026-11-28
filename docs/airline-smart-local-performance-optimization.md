# Airline Smart — Tối ưu hiệu năng local

Ngày đo: 13/11/2026 (Asia/Saigon). Không commit, không push. Báo cáo phân biệt thay đổi thực tế với thí nghiệm chưa áp dụng.

## 1. Phạm vi và môi trường đã kiểm tra

Giữ nguyên đặt vé, Dashboard, M01–M03; không mở M04–M20, không thay Sidebar/sitemap/quy trình nghiệp vụ. Source `E:\Projects\QLDAPM`, WSL `/mnt/e/Projects/QLDAPM`, website `http://localhost:8000`. PHP 8.4.27, Laravel 12.70.2, image `airline-php:dev`, ba MySQL 8.4, Mailpit, worker nghiệp vụ và mail-worker. Dịch vụ web dùng `php artisan serve --no-reload`. Container có giới hạn RAM quan sát 7,436 GiB; WSL có khoảng 4 GiB available, swap chưa dùng trong snapshot đầu. Composer đã bật optimize-autoloader; không cần bật thêm classmap authoritative.

## 2. Cách đo và giới hạn

Chrome thật qua Playwright, viewport 1440×1000, một tab, tài khoản admin local, cùng 12 URL và thứ tự trước/sau. Mỗi URL có ba lượt: xóa cache trình duyệt rồi truy cập, reload, truy cập lại khi cache đã có. “Lần đầu” là cache trình duyệt lạnh, **không** phải cold boot PHP/MySQL/OS. Tất cả lượt đo hoàn chỉnh trả HTTP 200. Dùng Navigation Timing cho TTFB, responseEnd, DCL/load; CDP cho byte mạng và thời gian Script/Layout/Task. Không nhập giá trị ước lượng vào bảng.

Query count/thời gian SQL đo riêng bằng Laravel DB::listen trên GET cùng cookie phiên, không sửa middleware production. Profiler CLI tách thời gian require autoload, bootstrap kernel và xử lý request/render; đây là tiến trình CLI mới mỗi mẫu, **không đồng nhất** với thời gian backend của PHP server đang ấm. Thời gian query của listener có thể gồm chi phí khởi tạo kết nối đầu tiên, không phải chỉ thời gian thực thi trong MySQL.

Ba lượt/trang là mẫu nhỏ; máy local có dao động và outlier. Nêu cả ba lượt và các trang chậm hơn; không suy ra SLA/p95 hoặc tốc độ production. Thời gian giữa các lượt có thể làm danh sách chuyến tương lai thay đổi theo đồng hồ, không thay đổi dữ liệu để giữ số đẹp. Không chạy migration/reset/seed trên dữ liệu chính.

## 3. Nguyên nhân chính có bằng chứng

1. Bind mount từ filesystem Windows tạo chi phí đọc PHP/Blade và bootstrap lớn. Microbenchmark cùng image, cùng 463 file PHP/29 Blade, ba cặp thử Windows và Linux, container `--network none`, không kết nối database.
2. Worker `BookingService::expire()` quét toàn bộ 990 dòng inventory, mở transaction/khóa từng chuyến, dù không có giữ chỗ quá hạn.
3. Danh sách sân bay lặp kiểm tra cùng quyền cho mỗi dòng; còn gọi lại cùng builder kiểm tra phạm vi.
4. CSS/JS trước đây bị gửi lại toàn bộ ở reload và warm revisit. JavaScript và tài nguyên không phải nguyên nhân chính của TTFB nhiều giây.

| Phép đo filesystem (median ms) | Windows E: | Bản sao Linux | Tỷ lệ thời gian Windows/Linux |
|---|---|---|---|
| autoload_ms | 873.7 | 19.1 | 45.7× |
| bootstrap_ms | 5,710.8 | 97.1 | 58.8× |
| php_read_ms | 5,941.6 | 8.5 | 702.3× |
| blade_read_ms | 197.0 | 0.3 | 643.3× |

Đây là đo đọc file/bootstrap, không phải tuyên bố website nhanh hơn hàng trăm lần. Bản sao Linux chỉ là bộ file cho thí nghiệm, không phải workspace thay thế hoàn chỉnh. Không di chuyển dự án chính, không đổi bind mount/volume hoặc kết nối DB chính. [Docker hướng dẫn về bind mount WSL](https://docs.docker.com/desktop/features/wsl/best-practices/).

## 4. Tốc độ trước tối ưu — ms

| Trang | TTFB lần đầu | TTFB reload | TTFB cache | Load cache |
|---|---|---|---|---|
| Dashboard | 8,456.7 | 3,843.9 | 3,858.3 | 3,943.3 |
| M01 — Sân bay | 4,819.6 | 8,876.5 | 4,514.6 | 4,588.1 |
| M01 — Chi tiết sân bay | 3,786.3 | 3,961.8 | 4,041.1 | 4,104.6 |
| M01 — Hạ tầng | 4,657.1 | 5,314.3 | 5,744.5 | 5,860.1 |
| M02 — Đường bay | 3,916.5 | 3,854.5 | 4,004.3 | 4,087.5 |
| M02 — Lịch định kỳ | 4,961.9 | 8,666.9 | 4,057.8 | 4,154.9 |
| M02 — Danh sách chuyến | 3,975.7 | 3,873.7 | 4,015.1 | 4,098.2 |
| M02 — Kiểm tra/cảnh báo | 3,864.9 | 3,617.1 | 3,755.7 | 3,841.4 |
| M02 — Phê duyệt/công bố | 4,915.3 | 4,028.0 | 3,858.0 | 3,946.1 |
| M03 — Theo dõi chuyến | 3,684.4 | 4,810.4 | 7,780.5 | 7,859.1 |
| M03 — Chi tiết điều hành | 3,704.2 | 3,731.4 | 3,821.7 | 3,897.3 |
| Đặt chuyến đi | 4,739.0 | 8,325.3 | 3,812.7 | 3,912.1 |

## 5. Những thay đổi đã áp dụng

- `BookingService::expire()`: chọn inventory của các chuyến có booking HELD đã quá hạn bằng subquery; giữ nguyên transaction, khóa inventory, kiểm tra lại điều kiện sau khóa, cập nhật exchange và audit. Không cache tồn chỗ/giá/thanh toán.
- `AirportController::index()`: dùng lại builder kiểm tra phạm vi đã tạo trước validation, giữ thứ tự kiểm tra quyền/validation.
- `m01/index.blade.php`: lấy danh sách scope quyền một lần trong lần render, dùng cùng phép kiểm tra thành viên cho từng sân bay. Không cache quyền giữa các request; endpoint cập nhật trạng thái vẫn kiểm tra quyền trực tiếp và dưới khóa như cũ.
- `backend/server.php`: router nhỏ tại extension point sẵn có của `artisan serve`, xác thực cache HTTP chỉ cho GET/HEAD CSS/JS dưới public. ETag theo nội dung, `Cache-Control: no-cache`: trình duyệt phải kiểm tra lại trước dùng; nội dung không đổi trả 304. Mọi request khác dùng lại router Laravel hiện tại. Không cache HTML, dữ liệu khách, API, tồn chỗ hoặc giao dịch. Thay đổi file được nhận ngay ở request tiếp theo.

Đã restart app để artisan chọn router và restart worker để nạp code mới. Không sửa compose/Dockerfile/php.ini/.env, không đổi volume, không bật production config, không thêm Redis/service/dependency.

## 6. Tốc độ sau tối ưu — ms

| Trang | TTFB lần đầu | TTFB reload | TTFB cache | Load cache |
|---|---|---|---|---|
| Dashboard | 8,035.1 | 3,308.9 | 3,192.9 | 3,289.9 |
| M01 — Sân bay | 4,463.4 | 7,756.2 | 3,694.1 | 3,765.7 |
| M01 — Chi tiết sân bay | 3,739.8 | 3,683.8 | 3,723.5 | 3,809.5 |
| M01 — Hạ tầng | 3,610.8 | 3,704.0 | 3,632.0 | 3,699.6 |
| M02 — Đường bay | 3,350.8 | 3,386.1 | 3,398.4 | 3,470.0 |
| M02 — Lịch định kỳ | 3,421.1 | 3,443.4 | 3,512.1 | 3,594.1 |
| M02 — Danh sách chuyến | 4,117.8 | 7,313.6 | 3,529.5 | 3,604.3 |
| M02 — Kiểm tra/cảnh báo | 3,387.4 | 3,450.8 | 3,367.3 | 3,437.2 |
| M02 — Phê duyệt/công bố | 3,377.4 | 3,448.6 | 3,642.1 | 3,719.4 |
| M03 — Theo dõi chuyến | 3,439.0 | 3,446.8 | 3,382.4 | 3,461.7 |
| M03 — Chi tiết điều hành | 3,204.1 | 3,247.1 | 3,852.8 | 3,966.5 |
| Đặt chuyến đi | 7,778.0 | 7,289.6 | 3,327.4 | 3,404.0 |

## 7. Đối chiếu trực tiếp

Số dương là giảm thời gian; số âm là mẫu sau chậm hơn. Median lấy ba lượt của từng trang, không chỉ chọn lượt tốt nhất.

| Trang | TTFB median trước | TTFB median sau | Giảm median | Cache trước → sau | Giảm cache |
|---|---|---|---|---|---|
| Dashboard | 3,858.3 | 3,308.9 | 14.2% | 3,858.3 → 3,192.9 | 17.2% |
| M01 — Sân bay | 4,819.6 | 4,463.4 | 7.4% | 4,514.6 → 3,694.1 | 18.2% |
| M01 — Chi tiết sân bay | 3,961.8 | 3,723.5 | 6.0% | 4,041.1 → 3,723.5 | 7.9% |
| M01 — Hạ tầng | 5,314.3 | 3,632.0 | 31.7% | 5,744.5 → 3,632.0 | 36.8% |
| M02 — Đường bay | 3,916.5 | 3,386.1 | 13.5% | 4,004.3 → 3,398.4 | 15.1% |
| M02 — Lịch định kỳ | 4,961.9 | 3,443.4 | 30.6% | 4,057.8 → 3,512.1 | 13.4% |
| M02 — Danh sách chuyến | 3,975.7 | 4,117.8 | -3.6% | 4,015.1 → 3,529.5 | 12.1% |
| M02 — Kiểm tra/cảnh báo | 3,755.7 | 3,387.4 | 9.8% | 3,755.7 → 3,367.3 | 10.3% |
| M02 — Phê duyệt/công bố | 4,028.0 | 3,448.6 | 14.4% | 3,858.0 → 3,642.1 | 5.6% |
| M03 — Theo dõi chuyến | 4,810.4 | 3,439.0 | 28.5% | 7,780.5 → 3,382.4 | 56.5% |
| M03 — Chi tiết điều hành | 3,731.4 | 3,247.1 | 13.0% | 3,821.7 → 3,852.8 | -0.8% |
| Đặt chuyến đi | 4,739.0 | 7,289.6 | -53.8% | 3,812.7 → 3,327.4 | 12.7% |

Không khẳng định mọi trang/lượt đều nhanh hơn. Cold/reload và trang đặt vé còn có outlier; phần filesystem vẫn chưa được thay đổi. Các số liệu là kết quả của tổng thay đổi, không phân bổ tỷ lệ TTFB cho từng dòng code.

## 8. Query count và chi phí backend riêng

| Trang | Query trước → sau | SQL ms trước → sau | CLI bootstrap ms trước → sau | CLI handle/render ms trước → sau |
|---|---|---|---|---|
| Dashboard | 15 → 15 | 77.7 → 69.9 | 5,019.5 → 4,534.7 | 4,182.9 → 3,363.6 |
| M01 — Sân bay | 32 → 8 | 123.4 → 67.7 | 4,940.3 → 4,727.9 | 5,328.1 → 4,220.7 |
| M01 — Chi tiết sân bay | 18 → 18 | 116.9 → 89.0 | 5,105.8 → 4,445.7 | 4,669.5 → 3,996.0 |
| M01 — Hạ tầng | 11 → 11 | 69.4 → 73.1 | 4,945.8 → 4,357.2 | 5,119.2 → 3,936.6 |
| M02 — Đường bay | 6 → 6 | 70.4 → 65.0 | 4,974.3 → 4,380.7 | 4,285.6 → 3,635.2 |
| M02 — Lịch định kỳ | 9 → 9 | 76.1 → 66.8 | 4,904.4 → 4,424.4 | 4,669.2 → 3,679.5 |
| M02 — Danh sách chuyến | 9 → 9 | 91.8 → 72.0 | 5,270.4 → 4,434.9 | 4,482.8 → 3,744.1 |
| M02 — Kiểm tra/cảnh báo | 7 → 7 | 74.5 → 66.0 | 5,517.7 → 4,530.0 | 4,688.6 → 3,681.7 |
| M02 — Phê duyệt/công bố | 9 → 9 | 73.9 → 65.3 | 5,685.8 → 4,334.4 | 4,320.8 → 4,003.6 |
| M03 — Theo dõi chuyến | 3 → 3 | 71.5 → 66.3 | 5,625.8 → 4,632.9 | 4,390.1 → 3,510.9 |
| M03 — Chi tiết điều hành | 6 → 6 | 78.3 → 61.5 | 5,385.2 → 4,508.2 | 3,970.9 → 3,294.5 |
| Đặt chuyến đi | 7 → 7 | 102.1 → 80.4 | 5,701.6 → 4,502.5 | 4,623.0 → 3,736.2 |

Danh sách sân bay: 14 lần `scopes()` trước (mỗi lần 2 query: kiểm tra bảng và lấy scope), sau còn 2 lần trong request, tổng query trang 32 → 8. Không đổi nội dung API, thứ tự, tổng số bản ghi, page size hoặc quyền ghi. Các trang danh sách chính đã paginate (12 dòng; lịch sử có giới hạn/phân trang); không đổi phân trang.

EXPLAIN đã kiểm tra trên truy vấn sân bay, chuyến khai thác, đề nghị danh mục và ứng viên booking quá hạn. Truy vấn worker mới dùng `bookings_status_index` và PK inventory theo eq_ref; không cần migration/index mới. Một số ORDER BY chuyến vẫn filesort nhưng tập dữ liệu hiện tại nhỏ và query ms không phải chi phí chính. Không thêm index hàng loạt hoặc bật slow query log trên DB đang dùng.

## 9. Worker trước/sau trên database nghiệm thu

Cùng bản sao `airline_core_acceptance_20261113`, 990 inventory, không có HELD quá hạn. Ba lượt, bao transaction ngoài và rollback, không reset DB.

| Chỉ số | Trước | Sau | Giảm |
|---|---|---|---|
| queries | 1,981.0 | 1.0 | 99.9% |
| ms | 2,740.4 | 1.4 | 99.9% |
| sql_ms | 1,926.6 | 1.1 | 99.9% |

SQL lựa chọn mới:

```sql
SELECT flight_id FROM inventory
WHERE flight_id IN (
  SELECT flight_id FROM bookings
  WHERE status = ? AND expires_at <= ?
);
```

Chuyến không có booking quá hạn không bị khóa vô ích. Chuyến có ứng viên vẫn đi qua chính transaction và kiểm tra lại dưới khóa inventory ban đầu. Giữ chỗ vừa đến hạn sau lúc chọn ứng viên sẽ được xét vòng kế tiếp, không đổi trạng thái thanh toán hay tính đúng tồn chỗ.

## 10. CPU, RAM và I/O

Ba snapshot docker stats không có benchmark web đang chạy ở mỗi giai đoạn; CPU là % theo Docker, không phải % tổng toàn máy.

| Container | CPU median trước | CPU median sau |
|---|---|---|
| airline-worker-1 | 50.5% | 0.2% |
| airline-db2-1 | 55.6% | 1.5% |
| airline-app-1 | 0.0% | 0.0% |

Các snapshot đầu cho thấy worker khoảng 32–33 MiB, app khoảng 70 MiB, MySQL khoảng 0,6–0,85 GiB/node. Không phát hiện thiếu RAM/swap là nguyên nhân chính; không chỉnh buffer pool hoặc giới hạn CPU/RAM. Docker Block I/O/Net I/O là bộ đếm tích lũy; không dùng tổng byte nhiều giờ để khẳng định băng thông tức thời hoặc tỷ lệ giảm disk I/O. Đọc file và Blade được đo trực tiếp ở mục 3. Raw snapshot trước/sau lưu riêng, không hứa giảm dung lượng RAM từ thay đổi query.

## 11. Frontend và tài nguyên

| Trang/lượt | CSS+JS transferSize trước (byte) | Sau (byte) |
|---|---|---|
| dashboard / lần đầu | 351426 | 351426 |
| dashboard / reload | 351426 | 900 |
| dashboard / cache | 351426 | 900 |
| booking / lần đầu | 351426 | 351426 |
| booking / reload | 351426 | 900 |
| booking / cache | 351426 | 900 |

Kích thước source không thay đổi: app.js 26.539 byte; app.css 91.876; modules.js 2.479; modules.css 5.892; m02.js 1.518; m02.css 4.765; Bootstrap CSS 232.111. Không thêm/minify thư viện, không đổi màu/bố cục/font/responsive, không sửa event submit/chống bấm lặp. Không cần build lại asset do không thay frontend CSS/JS hoặc bộ sync; hash nội dung HTTP đã đối chiếu với file public.

| Trang | Request cache trước → sau | Script ms cache trước → sau | Layout ms cache trước → sau | ResponseEnd ms cache trước → sau |
|---|---|---|---|---|
| Dashboard | 4 → 4 | 0.5 → 0.6 | 10.2 → 11.5 | 3,882.9 → 3,216.3 |
| M01 — Sân bay | 4 → 4 | 0.7 → 0.6 | 3.9 → 3.6 | 4,540.1 → 3,720.7 |
| M01 — Chi tiết sân bay | 4 → 4 | 0.6 → 0.8 | 2.9 → 4.7 | 4,062.4 → 3,750.6 |
| M01 — Hạ tầng | 4 → 4 | 0.8 → 0.5 | 9.3 → 3.6 | 5,779.7 → 3,653.4 |
| M02 — Đường bay | 6 → 6 | 0.7 → 0.7 | 2.3 → 4.1 | 4,030.8 → 3,421.2 |
| M02 — Lịch định kỳ | 6 → 6 | 1.4 → 0.9 | 2.6 → 3.4 | 4,093.3 → 3,538.9 |
| M02 — Danh sách chuyến | 6 → 6 | 0.7 → 0.8 | 5.4 → 4.1 | 4,041.6 → 3,551.4 |
| M02 — Kiểm tra/cảnh báo | 6 → 6 | 0.8 → 0.9 | 2.9 → 2.6 | 3,782.9 → 3,389.5 |
| M02 — Phê duyệt/công bố | 6 → 6 | 0.9 → 1.2 | 3.6 → 5.1 | 3,884.9 → 3,666.3 |
| M03 — Theo dõi chuyến | 6 → 6 | 0.7 → 0.7 | 2.2 → 4.1 | 7,807.0 → 3,410.7 |
| M03 — Chi tiết điều hành | 6 → 6 | 0.6 → 0.8 | 2.2 → 2.2 | 3,850.7 → 3,909.5 |
| Đặt chuyến đi | 4 → 4 | 1.7 → 1.8 | 5.9 → 5.4 | 3,848.2 → 3,350.0 |

Request count có thể không giảm vì xác thực cache vẫn gửi conditional GET; phần giảm là body truyền lại. Không thấy request AJAX trùng ở lần mở trang trong mẫu. modules.js cũ không phải tải nặng của các trang core đã đo; không sửa mã không có bằng chứng ảnh hưởng đáng kể. [HTTP cache validation](https://www.rfc-editor.org/rfc/rfc9111.html#name-validation).

## 12. File thay đổi và ngân sách dòng code

Đếm so với snapshot đầu phiên, tách khỏi những thay đổi Git chưa commit đã có của người dùng.

| File | Thêm | Xóa |
|---|---|---|
| backend/app/Modules/Booking/BookingService.php | 2 | 1 |
| backend/app/Http/Controllers/AirportController.php | 1 | 2 |
| backend/resources/views/m01/index.blade.php | 2 | 1 |
| backend/server.php | 28 | 0 |
| backend/tests/Scope/LocalPerformanceTest.php | 72 | 0 |

Tổng code runtime thêm 33 dòng/xóa 4 dòng; test thêm 72 dòng. Không tạo Controller/Service/Repository/middleware mới, không abstraction/cache/queue mới; không tạo component/framework/library frontend. Chỉ có router local nhỏ tại cơ chế có sẵn của Laravel và một lớp test. Các script đo/chạy thí nghiệm nằm trong storage private bị Git ignore, không trở thành tầng runtime của ứng dụng. Báo cáo này là file docs bổ sung duy nhất; không khôi phục các tài liệu người dùng đã xóa.

## 13. Kiểm thử thực tế

- Bộ hồi quy core hiện có: 5 tests, 208 assertions đạt; M01 preview/phê duyệt/lịch sử; M02 lập kế hoạch/phát sinh/trình/công bố; M03 khai thác; đặt chỗ/thanh toán mock/outbox/phát vé/tra cứu; Dashboard, vai trò, các trang/API ngoài phạm vi và phụ thuộc. Chạy bản sao file test với guard chỉ cho database nghiệm thu, giữ nguyên nội dung các test, transaction/rollback.
- Test mới: 2 tests, 14 assertions đạt. Expiry vẫn khóa inventory, bỏ qua giữ chỗ tương lai và vé CONFIRMED, không ghi audit lặp; giữ nguyên frozen flag. Quyền cập nhật sân bay thay đổi đúng khi bổ nhiệm/thu hồi giữa hai request, ghi trái quyền bị 403. Trước sửa, assertion query budget thất bại: 1.981 query thay vì 1.
- Cache HTTP: 5 asset trả nội dung/hash đúng, conditional GET 304, HEAD không body; sửa nội dung file thử có hiệu lực ngay và hỗ trợ weak ETag. File fixture đã dọn. Không kiểm thử bằng cách sửa CSS đang dùng của người dùng.
- Browser: 12 trang × 6 kích thước (1920, 1440, 1024, 768, 390, 320), không tràn toàn trang; không pageerror JavaScript. Sáu URL tìm kiếm/lọc/phân trang mở HTTP 200.
- PHP lint các file thay đổi đạt; git diff --check cho phạm vi sửa đạt. Không dùng test.sh/e2e.sh có bước tạo lại airline_test, không truncate/reset database.

Các bài ghi đều ở bản nghiệm thu và rollback; không chạy kịch bản ghi M01–M03, thanh toán, thay giá/tồn chỗ trên database local chính. Chưa chạy lại toàn bộ test suite gốc hoặc merchant thật; không coi test mock là nghiệm thu thanh toán production.

Đối chiếu main.innerText đã lưu trước/sau: 10/12 trang trùng hoàn toàn; Dashboard và chi tiết sân bay chỉ khác đồng hồ thời gian thực. Không sửa source CSS/JS, nhãn, menu hoặc dữ liệu để làm kết quả trùng. Kết quả chạy kết hợp cuối: **7 tests / 222 assertions đạt**.

## 14. Thí nghiệm không giữ lại

- `opcache.enable_cli=1`, timestamp validation bật, revalidate_freq=0: A/B ba trang trên cổng 8003 không cho cải thiện đáng tin cậy. Đo shutdown trong chính SAPI cli-server xác nhận OPcache bật và có hit; không suy từ `php -i` CLI rằng web chưa có OPcache.
- `opcache.enable_file_override=1`: không có lợi ích rõ trên workload này, không áp dụng.
- Không tắt validate_timestamps hoặc tăng khoảng kiểm tra source nhiều giây để làm điểm đẹp vì ảnh hưởng cập nhật code/Blade. Không bật config/route cache production trong môi trường Codex đang sửa.
- Container thí nghiệm và bốn bản sao filesystem tạm đã dọn; cấu hình PHP/Docker chính giữ nguyên. Nguồn cấu hình OPcache: [PHP Manual](https://www.php.net/manual/en/opcache.configuration.php).

## 15. Điểm còn chậm và đề xuất chưa thực hiện

TTFB vẫn ở mức vài giây vì filesystem Windows/bind mount; một số lượt đầu/reload có outlier cao. Không tuyên bố đã giải quyết triệt để việc mở/chuyển trang. Đề xuất để người dùng quyết định: tạo workspace đầy đủ trong filesystem Linux WSL, giữ bản E: làm bản gốc, kiểm thử cùng database bản sao trước chuyển môi trường. Chưa tự chuyển source, đổi bind mount/vendor volume hoặc runtime lưu trữ.

Không thêm index cho danh sách/chuyến chỉ vì thấy filesort khi query ms còn thấp; không thay đổi kết quả phân trang hoặc cắt dữ liệu FlightSearch để tăng tốc vì có thể làm sai facets, nối chuyến và các khoảng lọc toàn mạng. Không cache giá, tồn chỗ, thanh toán hoặc quyền giữa request. Chưa đủ căn cứ cho Redis, async navigation, preload ứng dụng, kiến trúc mới hoặc tinh chỉnh MySQL toàn cục.

## 16. Bằng chứng và cách tái kiểm tra

Bằng chứng local nằm tại `backend/storage/app/private/performance/` (Git ignore): `before-browser.json`, `after-browser.json`, `after-php-browser.json`, `before-profiles.json`, `after-profiles.json`, `before-worker.json`, `after-worker.json`, `fs-*-paired.jsonl`, `before-idle-stats.jsonl`, `after-idle-stats.jsonl`, `responsive.json`, `assets-validation.json`, `explain.json`, `regression.log`. Đây là dữ liệu đo thật; file browser-auth.json chứa cookie nên chỉ giữ private và không đưa vào báo cáo/Git.

Sau khi mở đúng Docker/WSL, kiểm tra bình thường bằng `docker compose --env-file backend/.env ps`, truy cập `/health/ready`, và xem log app/worker. Router cache có hiệu lực sau restart app; không cần đổi schema hay chạy migration. Muốn chạy test hiệu năng mới phải dùng database nghiệm thu đúng guard, không trỏ test sang DB chính.

Khôi phục riêng phần tối ưu nếu cần: sửa lại đúng các dòng đã nêu theo snapshot đầu phiên, bỏ router local này để artisan dùng router Laravel có sẵn, rồi restart app/worker; không git reset/stash và không khôi phục đè các thay đổi trước đó của người dùng. Không commit/push, không đưa secret vào báo cáo.
