# Hoàn Mỹ · Demo đặt lịch khám

Bản demo đồ án QLDACNTT mô phỏng việc đặt lịch tại một bệnh viện giả lập mang tên Hoàn Mỹ. Giao diện dùng HTML5, CSS3 và JavaScript thuần. Máy chủ dùng PHP và MySQL. Tên người đặt lịch, số điện thoại và hình ảnh đều là dữ liệu minh họa.

## Chạy bằng PHP và MySQL

1. Yêu cầu PHP 8.2 trở lên với `pdo_mysql` và `mbstring`. Có thể dùng PHP có sẵn trong XAMPP. Cơ sở dữ liệu của bản demo dùng **MySQL Community Server 8.4 LTS** trên `127.0.0.1:3307`.
2. Trên máy đã cấu hình `.local-mysql`, từ thư mục `hoan-my-demo` chạy `powershell -ExecutionPolicy Bypass -File .\start-local.ps1`. Lệnh sẽ khởi động MySQL khi cần, kiểm tra phiên bản máy chủ rồi mở hai cổng web. Nếu PHP nằm ở vị trí khác, truyền `-PhpPath` kèm đường dẫn tới `php.exe`.
3. Mở [trang khách](http://127.0.0.1:8000/) và [trang quản lý bệnh viện](http://127.0.0.1:8001/) ở hai tab. Cả hai cùng kết nối MySQL và lưu phiên đăng nhập riêng.

Trên máy mới, cài [MySQL Community Server](https://dev.mysql.com/downloads/mysql/8.4.html?os=3), dùng tài khoản quản trị để nhập `database/schema.sql` và nhập `database/demo-data.sql` nếu cần dữ liệu mẫu. Cấp quyền `SELECT`, `INSERT`, `UPDATE` trên `hoan_my_demo` cho tài khoản ứng dụng. Đặt `HOANMY_DB_HOST`, `HOANMY_DB_PORT`, `HOANMY_DB_USER`, `HOANMY_DB_PASSWORD` trong PowerShell trước khi chạy launcher nếu dùng máy chủ MySQL đã cài riêng. Cấu hình cục bộ và dữ liệu MySQL nằm trong `.local-mysql`, bên ngoài thư mục `public`. Có thể đổi mã truy cập nhân viên qua `HOANMY_DEMO_PIN`.

## Kịch bản trình bày

1. Mở **Trang chủ**. Dùng mũi tên hoặc chấm điều hướng để xem ba slide. Trong **Chuyên khoa**, bấm **Xem chi tiết** để đọc các nhu cầu khám và thông tin chuẩn bị, hoặc bấm **Đặt lịch** để điền sẵn chuyên khoa.
2. Vào **Đặt lịch khám**, nhập thông tin mẫu như **Nguyễn Minh An** và **0900000001**, chọn một ngày sau ngày hiện tại, chọn giờ **09:00**, rồi gửi yêu cầu. Ghi nhận mã lịch và trạng thái chờ xác nhận.
3. Mở [Quản lý bệnh viện](http://127.0.0.1:8001/) ở tab riêng, nhập mã demo **4100**. Mở lịch vừa đặt, đổi giờ sang **10:00**, rồi bấm **Xác nhận lịch**.
4. Hệ thống đưa lịch đã xác nhận vào luồng nhắc trước giờ khám 24 giờ. Nếu muốn trình bày ngay, nhân viên bấm **Tua đến giờ gửi**. Khách mở **Hộp thư Zalo** từ chi tiết lịch rồi bấm **Mở tin nhắc**. Nhân viên sẽ thấy trạng thái **Khách đã xem**. Mỗi giờ hẹn chỉ tạo một tin nhắc.
5. Mở **Lịch hẹn của tôi** để xem các lịch sắp tới và đã qua. Trên trình duyệt khác, dùng mã lịch hẹn và số điện thoại đã đặt để thêm từng lịch vào danh sách.

## Tư vấn và tiếp đón

- Ở phía khách, bấm **Chat tư vấn** ở góc dưới bên phải, chọn một câu hỏi mẫu rồi bấm **Gặp nhân viên**. Ở tab quản lý cổng 8001, đăng nhập và mở **Hộp thư tư vấn** để trả lời. Tin nhắn cập nhật tự động trong khung chat.
- Chấm đỏ trên **Chat tư vấn**, **Hộp thư tư vấn** và từng hội thoại đánh dấu tin nhắn chưa đọc. Chấm tắt sau khi bên nhận mở hội thoại và xem phần tin mới nhất. Hộp thư nhân viên dùng trạng thái đã đọc chung của phiên bản demo.
- Trong **Quản lý lịch hẹn**, có thể tìm theo tên, số điện thoại hoặc mã lịch, rồi lọc theo chuyên khoa và trạng thái. Khi mở lịch chờ xác nhận, nhân viên có thể xác nhận hoặc từ chối kèm lý do. Lịch đã xác nhận có thể ghi nhận **Đã tiếp đón** rồi **Đã hoàn tất**. Lịch bị từ chối giải phóng khung giờ và vẫn còn trong lịch sử của khách.
- Mở **Bệnh nhân** để xem các lượt đặt theo cặp họ tên và số điện thoại đã dùng khi đặt lịch. Tên khác nhau dùng chung số điện thoại có thể được tra cứu thành từng dòng riêng. Chi tiết lịch hiển thị thời điểm xác nhận, đổi giờ, từ chối, tiếp đón và hoàn tất cho các thao tác kể từ khi cập nhật.

## API quản lý bệnh viện

Gọi API tại `http://127.0.0.1:8001/staff-api.php?resource=...`. `GET session` trả về `csrf_token`. Gửi mã ở header `X-CSRF-Token` cho các yêu cầu thay đổi dữ liệu, đồng thời giữ cookie phiên. Khi gửi dữ liệu JSON, đặt header `Content-Type: application/json`.

| Tài nguyên | Phương thức | Tham số và nội dung |
|---|---|---|
| `session` | `GET`, `POST`, `DELETE` | Xem phiên, đăng nhập với `{"pin":"4100"}`, đăng xuất |
| `overview` | `GET` | Số lịch theo trạng thái, số lịch quá giờ và yêu cầu chờ tư vấn |
| `appointments` | `GET` | Lọc danh sách với `q`, `status`, `department`, `date`, `p`. Lọc theo bệnh nhân với cả `name` và `phone`. Dùng `code` để xem chi tiết và lịch sử thao tác |
| `appointments` | `PATCH` | Dùng `code`. JSON chứa `status` là `confirmed`, `rejected`, `checked_in` hoặc `completed`. Khi xác nhận hoặc đổi giờ có thể gửi cả `date` và `slot`. Khi từ chối có thể gửi `reason` |
| `patients` | `GET` | Danh sách bệnh nhân theo lượt đặt với `q` và `p` |
| `reminders` | `GET`, `POST` | Dùng `code` để xem hoặc tạo tin nhắc mô phỏng |
| `support` | `GET`, `POST` | Xem hàng chờ hoặc dùng `chat` để mở cuộc trò chuyện. Gửi JSON chứa `message` để trả lời |

Tham số `date` có dạng `YYYY-MM-DD`, `slot` có dạng `HH:MM`. Danh sách lịch và bệnh nhân trả về tối đa 25 dòng mỗi trang cùng `has_more`. Các giờ khám, tiếp đón và tư vấn dùng múi giờ Việt Nam. Ngoài `session`, mọi tài nguyên yêu cầu phiên nhân viên.

## Dữ liệu mẫu

Sau khi nhập `database/schema.sql`, có thể nhập thêm `database/demo-data.sql` để có 12 lịch hẹn tại ba chuyên khoa và 4 tin nhắc mô phỏng. Ngày khám được tính theo ngày nhập dữ liệu. Nhập lại tệp sẽ bỏ qua mã đã có và khung giờ đã kín.

- Dùng số `0900000001` để tra cứu các mã `HM-DE000001`, `HM-DE000002` và `HM-DE000003`. Ba lịch lần lượt minh họa lịch sắp tới đã xác nhận, lịch đã qua đã xác nhận và lịch quá giờ chưa xác nhận.
- Mở lịch `HM-DE000004` trong **Khu vực nhân viên** để thử xác nhận và bấm **Tua đến giờ gửi**.

## Cấu trúc mã nguồn

| Đường dẫn | Nội dung |
|---|---|
| `public/index.php` | Điểm vào website, xử lý form, kiểm tra phiên và điều hướng. |
| `public/staff-api.php` | Điểm vào API JSON của khu vực quản lý bệnh viện. |
| `public/assets/` | CSS, JavaScript và ảnh minh họa carousel. |
| `app/` | Giao diện HTML được PHP dựng, logic đặt lịch và nhắc lịch. |
| `database/schema.sql` | Cấu trúc MySQL, ràng buộc trùng giờ và trùng tin nhắc. |

Hộp thư Zalo và đồng hồ nhắc lịch chạy trong bản demo. `start-local.ps1` khởi động tiến trình kiểm tra tin đến hạn mỗi 5 giây. Có thể chạy riêng `php bin/process-reminders.php` để kiểm tra một lần. Mỗi chuyên khoa minh họa có một lịch cho mỗi khung giờ.
