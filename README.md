# WebCV_AI — Tạo CV bằng Chat AI

Ứng dụng PHP/MySQL chạy trên XAMPP, hỗ trợ đăng ký tài khoản, tạo CV bằng form hoặc Chat AI, lưu/chỉnh sửa/xóa CV, chọn 1 trong 8 bố cục, xem trước và in ra PDF.

## Chức năng hiện có

- Đăng ký, đăng nhập, đăng xuất; đổi mật khẩu khi đã đăng nhập.
- Chat Gemini có lưu phiên theo tài khoản và khôi phục nội dung khi mở lại trang.
- Tạo CV bằng form hoặc chat; sửa, xóa, đổi bố cục, xem trước và in PDF.
- Tải ảnh đại diện JPG/PNG/WEBP, tối đa 3 MB.
- Bộ lọc mẫu CV và trang tài khoản.

PDF được tạo bằng hộp thoại in của trình duyệt (`window.print()`), không dùng thư viện tạo PDF phía máy chủ. Trong hộp thoại in, chọn **Save as PDF / Lưu dưới dạng PDF**. Database mới có 8 mẫu CV nhưng **không có tài khoản demo**; đăng ký tài khoản trên website.

## Yêu cầu

- PHP 8.0 trở lên với `pdo_mysql`, `mbstring` và `curl` (cURL dùng cho Gemini).
- Apache bật `mod_rewrite` và cho phép `.htaccess`.
- MySQL hoặc MariaDB tương thích, XAMPP.

## Cài đặt mới bằng XAMPP

1. Cài XAMPP có Apache, PHP và MySQL/MariaDB. Đặt thư mục dự án bên trong thư mục `htdocs` của XAMPP. Checkout hiện tại nằm trong `htdocs\WebCV_AI-ban-moi-nhat`; trong VS Code, mở đúng thư mục checkout này, không mở `public` hoặc một bản sao cũ.
2. Nếu dự án chưa có cấu hình local, sao chép `includes\config.example.php` thành `includes\config.php`. Nếu `config.php` đã tồn tại, **không ghi đè**; giữ nguyên credential và chỉ cập nhật các giá trị cần thiết.
3. Trong `includes\config.php`, cấu hình `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`. Mặc định XAMPP là `localhost:3306`, database `cv_app`, user `root`, mật khẩu rỗng. Không đưa API key/mật khẩu thật vào Git.
4. Bật Apache và MySQL trong XAMPP Control Panel. Apache phải bật `mod_rewrite` và cho phép `.htaccess` (`AllowOverride All`). Cấu hình trong repository đã được kiểm tra với thiết lập XAMPP này.
5. Mở `http://localhost/phpmyadmin`, chọn **Import**, nạp file `database.sql` ở thư mục gốc dự án. SQL tự tạo database `cv_app`, 4 bảng, khóa ngoại/index và 8 mẫu CV. Không import file này vào database đang có dữ liệu.
6. Để dùng Chat AI, điền `GEMINI_API_KEY` trong `includes\config.php`. API key chỉ được dùng phía PHP; không đưa key vào JavaScript, README, ảnh chụp hoặc Git. Nội dung hội thoại được gửi tới Gemini để xử lý.
7. Truy cập `http://localhost/<ten-thu-muc-du-an>/`; trang gốc chuyển tiếp đến `public/home.php`. Đăng ký tài khoản, đăng nhập rồi thử Dashboard, tạo CV và các chức năng cần demo.

`includes\config.php` và dữ liệu ảnh tải lên được Git bỏ qua. Không chia sẻ file cấu hình local hoặc ảnh chụp có chứa credential.

### Nâng cấp database đã có

Sao lưu trước. Không chạy lại `database.sql` trên database hiện tại. Các file trong `database_migrations` chỉ dành cho schema cũ tương ứng và chạy một lần: `001_session_version.sql` bổ sung `session_version` để thu hồi phiên đăng nhập sau khi đổi mật khẩu; `002_chat_persistence.sql` chuyển schema chat cũ sang `chat_state` và giữ cột `messages` cũ; `003_remove_password_reset.sql` xóa riêng bảng token reset còn sót từ phiên bản cũ. Sao lưu trước khi chạy migration 003. Không chạy migration nếu cột/bảng đã ở trạng thái đích; kiểm tra schema trước để tránh lỗi.

## Cấu trúc và dữ liệu

- `public/`: giao diện, JavaScript/CSS, preview và ảnh người dùng tải lên.
- `api/`: endpoint chat, session chat, lưu/tải/sửa/xóa CV và upload avatar.
- `includes/`: kết nối PDO, xác thực, kiểm tra dữ liệu và chat state.
- `database.sql`: `users`, `templates`, `cvs`, `chat_sessions`; quan hệ xóa cascade/set null và index chat.
- `database_migrations/`: nâng cấp schema cũ; không dùng khi khởi tạo database mới.

Các bố cục CV được dựng trong `public/preview.php`; `templates/template1.php`–`template3.php` từng là file rỗng, không được tham chiếu và đã bị loại bỏ. Mẫu PDF hiện tại phụ thuộc bố cục in của trình duyệt.

## Kiểm thử đã thực hiện

Kiểm thử trên bản sao cô lập và database mới, không tác động database `cv_app` đang dùng:

- Import SQL mới thành công: 4 bảng và 8 mẫu CV; không tạo tài khoản demo.
- Kiểm tra HTTP luồng chính: đăng ký/đăng nhập/đăng xuất, đổi mật khẩu khi đã đăng nhập, tạo/lưu/tải/sửa/xóa CV, đổi mẫu, preview, kiểm tra dữ liệu sai, khôi phục lịch sử chat và lưu CV từ chat.
- Chat được kiểm tra bằng Gemini mock chạy cục bộ; không gửi API key hoặc dữ liệu kiểm thử tới Google.
- XAMPP hiện tại trả redirect từ thư mục dự án đến trang chủ; trang chủ tải thành công; truy cập trực tiếp file cấu hình bị Apache chặn.
- PHP lint, JavaScript syntax và kiểm tra cấu hình Apache được chạy cho phiên bản hoàn thiện trước khi bàn giao.

Khôi phục mật khẩu qua email hiện không nằm trong phạm vi phiên bản nộp. Gemini thật và lưu PDF từ hộp thoại trình duyệt cần được kiểm tra thủ công trước buổi demo.

## Checklist thao tác và ảnh báo cáo

1. **Cài đặt:** chụp XAMPP đang bật Apache/MySQL, database `cv_app` và các bảng sau import.
2. **Tài khoản:** chụp form đăng ký, trang đăng nhập và Dashboard sau khi đăng nhập.
3. **CV thủ công:** chụp form có dữ liệu, danh sách CV, thao tác sửa/đổi mẫu và preview.
4. **Chat AI:** chụp phiên hỏi đáp, tải lại trang để chứng minh khôi phục lịch sử, màn hình chọn mẫu và CV hoàn tất.
5. **Xuất PDF:** chụp preview, hộp thoại in với **Save as PDF**, và PDF kết quả đã lưu (ẩn thông tin cá nhân).
6. **Tài khoản:** chụp thao tác đổi mật khẩu sau khi đăng nhập.
7. **Ghi chú báo cáo:** ghi phiên bản PHP/MySQL, kết quả kiểm thử, giới hạn mock-vs-API thật và lỗi nếu có.

## Bảo mật và giới hạn

**Demo localhost:** Cấu hình mặc định `root` không mật khẩu chỉ phù hợp MySQL local không mở ra mạng. Không dùng dữ liệu thật trong chat vì hội thoại được gửi tới nhà cung cấp AI. Không chia sẻ API key hoặc file upload.

**Chưa phù hợp production:** Checkout XAMPP hiện tại chạy PHP 8.0.30 (nhánh đã hết hỗ trợ bảo mật); chưa có CSRF token cho biểu mẫu/API dùng session cookie và chưa có rate limit đăng nhập/chat. Triển khai công khai còn cần PHP/Apache/MariaDB được hỗ trợ, HTTPS, tài khoản DB quyền tối thiểu, CSRF/rate-limit và cấu hình bảo mật máy chủ. Không mở website này ra Internet ở trạng thái hiện tại.

Một ghi chú cũ trong dự án cảnh báo API key từng xuất hiện trong ZIP chia sẻ. Nếu key đó chưa được thu hồi, chủ dự án cần tự revoke và tạo key mới trong Google AI Studio; checkout này không thay đổi credential local.

## Môi trường XAMPP đã kiểm tra

Checkout trong `htdocs\WebCV_AI-ban-moi-nhat`; Apache 2.4.58, PHP 8.0.30, MariaDB 10.4.32. Apache `mod_rewrite`, `.htaccess`, PDO MySQL, cURL và mbstring đã được xác nhận hoạt động. Môi trường này dùng cho demo localhost; cần nâng PHP trước khi triển khai bên ngoài.
