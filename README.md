# WebCV_AI — Website tạo CV bằng AI

## Yêu cầu
- PHP 8.0+
- MySQL 8+ hoặc MariaDB tương thích
- Apache/MySQL qua XAMPP và các extension PHP `pdo_mysql`, `mbstring`, `curl`
- Composer để cài PHPMailer và các thư viện đã khai báo trong `composer.lock`

## Cài đặt trên XAMPP
1. Giải nén thư mục `WebCV_AI` vào `C:\xampp\htdocs\WebCV_AI`.
2. Với database mới, import `database.sql` bằng phpMyAdmin. File này tạo database `cv_app` và 8 mẫu CV; không tạo tài khoản demo.
3. Sao chép `includes/config.example.php` thành `includes/config.php`, rồi chỉnh thông tin database trong file cấu hình. Mặc định database là `cv_app`, user `root`, mật khẩu rỗng.
4. Bật Apache và MySQL trong XAMPP.
5. Chạy `composer install` tại thư mục dự án. Nếu Composer báo thiếu `ext-gd`, bật extension GD trong PHP CLI của XAMPP; mPDF hiện chưa được gọi khi xuất PDF, nhưng vẫn là dependency được khai báo.
6. Điền `GEMINI_API_KEY` để dùng chat AI; cấu hình các giá trị SMTP trong `includes/config.php` để gửi email đặt lại mật khẩu.
7. Truy cập `http://localhost/WebCV_AI/public/home.php`.
8. Tạo tài khoản tại **Đăng ký**, sau đó đăng nhập và vào Dashboard.

### Nâng cấp database đã có dữ liệu

Không import lại `database.sql` lên một database đang sử dụng. Sao lưu database trước, sau đó chọn database `cv_app` và chạy lần lượt `database_migrations/001_password_reset.sql` rồi `database_migrations/002_chat_persistence.sql`. Đây là migration chạy một lần, bổ sung schema mà không xóa user/CV; cột chat `messages` cũ và dữ liệu trong đó được giữ lại, nhưng các cuộc hội thoại cũ không được chuyển sang `chat_state`.

## Các luồng đã đồng bộ
- Chưa đăng nhập mà vào Dashboard/trang tạo CV/mẫu CV: chuyển về đăng nhập và hiển thị thông báo.
- Đăng nhập sai: hiển thị thông báo email hoặc mật khẩu không chính xác.
- Đăng ký với email đã tồn tại: hiển thị thông báo và không tạo tài khoản trùng.
- Đăng ký thành công: tự đăng nhập, chuyển Dashboard và hiển thị thông báo thành công.
- Đăng xuất: quay lại đăng nhập và hiển thị thông báo đã đăng xuất.
- Các liên kết điều hướng giữa Dashboard, Mẫu CV, Tạo CV và Tài khoản đã được sửa về đúng trang.

## Lưu ý
- Tạo CV bằng chat lưu trạng thái theo tài khoản và khôi phục khi tải lại trang hoặc đăng nhập lại. Mỗi tài khoản có một phiên chat đang làm; phiên đang làm hết hạn sau 90 ngày không hoạt động, phiên hoàn tất sau 30 ngày.
- Đặt lại mật khẩu gửi liên kết qua SMTP. Token chỉ dùng một lần, hết hạn sau 30 phút; sau khi đổi mật khẩu, các phiên đăng nhập cũ bị vô hiệu hóa.
- Bộ lọc mẫu CV hỗ trợ nhóm Sinh viên, Kinh nghiệm và Sáng tạo trên cả hai trang danh sách mẫu.
- Cần cấu hình `GEMINI_API_KEY` trước khi sử dụng các chức năng AI tích hợp Gemini.
- Không dùng cấu hình database mặc định cho môi trường production. Hãy đặt mật khẩu mạnh, bật HTTPS và cấu hình bảo vệ CSRF/rate limit trước khi triển khai công khai.

## Giao diện dùng chung (bản cập nhật)
- Các trang sử dụng chung font Inter và stylesheet `public/css/app-consistent.css`.
- Sidebar được chuẩn hóa về chiều rộng, màu sắc, trạng thái active và responsive trên màn hình nhỏ.
- Trang `public/account.php` cho phép cập nhật tên hiển thị và đổi mật khẩu.
- Menu Tài khoản trỏ về `account.php`; đăng xuất dùng `logout.php`.
- Cần có PHP 8+, MySQL và import `database.sql` trước khi chạy. Nếu Google Fonts không có Internet, trình duyệt sẽ dùng font hệ thống thay thế.


## Cập nhật luồng lưu, chỉnh sửa và xuất CV

- Trang chủ có thể mở tại `public/home.php`; khi đã đăng nhập sẽ hiển thị tên tài khoản, không cần avatar. `home.html` tự chuyển đến `home.php`.
- Tạo CV tại `public/create-cv-form.php`, chọn một trong 8 mẫu và lưu vào bảng `cvs`.
- CV đã lưu xuất hiện trong Dashboard; nút Xem mở `preview.php?id=...`, nút Sửa mở `edit-cv.php?id=...`; sau khi lưu chỉnh sửa có thể xem và sửa tiếp.
- Nút **Xuất PDF** mở hộp thoại in của trình duyệt. Chọn **Save as PDF / Lưu dưới dạng PDF** để tải tệp; luồng hiện tại không gọi mPDF.
- Đã chạy `php -l` cho các file PHP. Cần kiểm tra kết nối MySQL trên máy chạy XAMPP của bạn trước khi sử dụng.


## Chat AI tạo CV (đã tích hợp)

1. Tạo `includes/config.php` từ `includes/config.example.php` và đặt `GEMINI_API_KEY`.
2. Cấu hình database, bật Apache/MySQL và import database mới hoặc áp dụng migration cho database cũ.
3. Đăng nhập website, vào Dashboard → **Chat với AI**.
4. Trả lời các câu hỏi của trợ lý. Khi AI tóm tắt và hỏi xác nhận, hãy đồng ý tạo CV.
5. Chọn mẫu, thêm ảnh/chứng chỉ nếu muốn rồi bấm **Hoàn tất và xem CV**. Website lưu CV cho tài khoản hiện tại và mở trang xem trước.

### Nếu chat báo lỗi
- `Bạn chưa nhập Gemini API key`: kiểm tra lại `GEMINI_API_KEY` trong `includes/config.php`.
- `PHP chưa bật extension cURL`: mở XAMPP → Apache → Config → PHP (php.ini), tìm `;extension=curl`, bỏ dấu `;`, lưu và khởi động lại Apache.
- Lỗi quota/429: API key đã chạm hạn mức hoặc bị giới hạn; kiểm tra Google AI Studio.
- Lỗi kết nối database: kiểm tra `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.

API key chỉ được dùng trong PHP ở máy chủ, không được nhúng vào mã JavaScript. Model đang cấu hình là `gemini-3.8-flash`; nếu Google thay đổi quyền truy cập model, có thể cập nhật endpoint `GEMINI_API_URL` trong `includes/config.php`.

### Đặt lại mật khẩu

Trang **Quên mật khẩu** cần SMTP hoạt động. Khai báo `SMTP_HOST`, `SMTP_PORT`, `SMTP_USERNAME`, `SMTP_PASSWORD`, `SMTP_ENCRYPTION`, `SMTP_FROM_EMAIL`, `SMTP_FROM_NAME` và `APP_BASE_URL` trong cấu hình local. Nếu SMTP chưa cấu hình, trang sẽ báo rằng không thể gửi liên kết; không xác định cho người ngoài biết email có tài khoản hay không.
