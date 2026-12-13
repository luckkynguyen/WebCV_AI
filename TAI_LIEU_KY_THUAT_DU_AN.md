# TÀI LIỆU KỸ THUẬT DỰ ÁN

## WEB APP TẠO CV BẰNG CHAT AI

> Công nghệ: HTML + CSS + JavaScript + PHP (thuần) + MySQL
> Quy mô: Nhóm 2 người
> Môi trường: Chạy local bằng XAMPP
> Thời gian: 12 tuần

> **Trạng thái triển khai:** Các chức năng gồm đăng ký/đăng nhập/đăng xuất, đổi mật khẩu khi đã đăng nhập, chat AI có lưu/khôi phục phiên, tạo và quản lý CV, 8 bố cục, xem trước và in ra PDF từ trình duyệt. Khôi phục mật khẩu qua email không nằm trong phạm vi phiên bản này. Chat chỉ lưu một phiên đang làm trên mỗi tài khoản; phiên đang làm được dọn sau 90 ngày, phiên hoàn tất sau 30 ngày khi người dùng mở chat. Cài mới dùng `database.sql`; cài đặt đã có dữ liệu phải dùng migration tương ứng, không import schema mới lên database đang dùng. PDF dùng `window.print()`; mPDF không còn là dependency. Template PHP rỗng/không được dùng đã bị loại bỏ; bố cục hiện được dựng trong `public/preview.php`.

## Mục lục

- [1. TỔNG QUAN DỰ ÁN](#1-tổng-quan-dự-án)
  - [1.1. Tên dự án](#11-tên-dự-án)
  - [1.2. Mục tiêu](#12-mục-tiêu)
  - [1.3. Nguyên tắc hoạt động của AI](#13-nguyên-tắc-hoạt-động-của-ai)
- [2. PHẠM VI VÀ GIỚI HẠN](#2-phạm-vi-và-giới-hạn)
  - [2.1. Bao gồm](#21-bao-gồm)
  - [2.2. Không bao gồm](#22-không-bao-gồm)
- [3. YÊU CẦU CHỨC NĂNG](#3-yêu-cầu-chức-năng)
- [4. KIẾN TRÚC HỆ THỐNG](#4-kiến-trúc-hệ-thống)
  - [4.1. Mô hình tổng thể](#41-mô-hình-tổng-thể)
  - [4.2. Vai trò các thành phần](#42-vai-trò-các-thành-phần)
  - [4.3. Luồng dữ liệu khi dùng form](#43-luồng-dữ-liệu-khi-dùng-form)
  - [4.4. Luồng dữ liệu khi dùng chat AI](#44-luồng-dữ-liệu-khi-dùng-chat-ai)
- [5. CÔNG NGHỆ SỬ DỤNG](#5-công-nghệ-sử-dụng)
- [6. THIẾT KẾ CƠ SỞ DỮ LIỆU](#6-thiết-kế-cơ-sở-dữ-liệu)
  - [6.1. Bảng users](#61-bảng-users)
  - [6.2. Bảng cvs](#62-bảng-cvs)
  - [6.3. Định dạng JSON CV](#63-định-dạng-json-cv)
- [7. API NỘI BỘ](#7-api-nội-bộ)
- [8. LUỒNG HOẠT ĐỘNG CHI TIẾT](#8-luồng-hoạt-động-chi-tiết)
  - [8.1. Đăng ký / Đăng nhập](#81-đăng-ký-đăng-nhập)
  - [8.2. Tạo CV bằng form](#82-tạo-cv-bằng-form)
  - [8.3. Tạo CV bằng chat AI](#83-tạo-cv-bằng-chat-ai)
  - [8.4. Chỉnh sửa CV](#84-chỉnh-sửa-cv)
  - [8.5. Xóa CV](#85-xóa-cv)
  - [8.6. Xuất PDF](#86-xuất-pdf)
- [9. THIẾT KẾ GIAO DIỆN](#9-thiết-kế-giao-diện)
  - [9.1. Các trang chính](#91-các-trang-chính)
  - [9.2. Yêu cầu template CV](#92-yêu-cầu-template-cv)
- [10. TÍCH HỢP AI CHATBOT](#10-tích-hợp-ai-chatbot)
  - [10.1. Nhà cung cấp AI](#101-nhà-cung-cấp-ai)
  - [10.2. Quản lý trạng thái hội thoại](#102-quản-lý-trạng-thái-hội-thoại)
  - [10.3. Luồng hỏi của AI (cố định)](#103-luồng-hỏi-của-ai-cố-định)
  - [10.4. System Prompt (mẫu)](#104-system-prompt-mẫu)
  - [10.5. Hoàn tất và lưu CV](#105-hoàn-tất-và-lưu-cv)
- [11. XUẤT PDF](#11-xuất-pdf)
  - [11.1. Lưu PDF](#111-lưu-pdf)
- [12. BẢO MẬT](#12-bảo-mật)
- [13. CẤU TRÚC THƯ MỤC CHUẨN HÓA](#13-cấu-trúc-thư-mục-chuẩn-hóa)
- [14. KẾ HOẠCH TRIỂN KHAI 12 TUẦN](#14-kế-hoạch-triển-khai-12-tuần)
- [15. RỦI RO VÀ BIỆN PHÁP KHẮC PHỤC](#15-rủi-ro-và-biện-pháp-khắc-phục)
- [16. HƯỚNG DẪN CÀI ĐẶT VÀ CHẠY LOCAL](#16-hướng-dẫn-cài-đặt-và-chạy-local)
- [17. KẾT LUẬN](#17-kết-luận)

### 1. TỔNG QUAN DỰ ÁN

#### 1.1. Tên dự án

**Web App Tạo CV bằng Chat AI**

#### 1.2. Mục tiêu

Xây dựng một web app chạy hoàn toàn trên local, cho phép người dùng tạo CV nhanh chóng thông qua hai phương thức:

Phương thức 1 – Form truyền thống: Người dùng điền thông tin vào form có cấu trúc.

Phương thức 2 – Chat với AI: Người dùng trò chuyện với AI, cung cấp thông tin bằng ngôn ngữ tự nhiên. AI sẽ thu thập dữ liệu, hỏi những phần còn thiếu, viết lại câu chữ chuyên nghiệp và tạo ra dữ liệu CV có cấu trúc.

Sau khi CV được tạo (dù bằng cách nào), người dùng có thể xem trước, chỉnh sửa, chọn mẫu template và xuất file PDF.

#### 1.3. Nguyên tắc hoạt động của AI

AI không được phép tự bịa thông tin (họ tên, kinh nghiệm, kỹ năng, học vấn...).

AI chỉ sử dụng dữ liệu người dùng cung cấp.

AI có thể viết lại câu chữ cho mạch lạc, chuyên nghiệp hơn, nhưng không thêm bớt sự kiện.

AI không quản lý trạng thái hội thoại; PHP quản lý trạng thái và điều khiển luồng.

### 2. PHẠM VI VÀ GIỚI HẠN

#### 2.1. Bao gồm

Đăng ký, đăng nhập, đăng xuất.

Dashboard quản lý danh sách CV.

Tạo CV bằng form.

Tạo CV bằng chat AI.

Chọn một trong 8 template CV.

Xem trước CV (preview).

Chỉnh sửa CV (form giống hệt form nhập liệu ban đầu).

Lưu, cập nhật, xóa CV.

Xuất CV ra PDF.

Chatbot AI thu thập thông tin và tạo CV.

#### 2.2. Không bao gồm

Drag & Drop CV Builder.

Hệ thống tuyển dụng, nhà tuyển dụng.

Đa ngôn ngữ (chỉ tiếng Việt).

AI tự sinh nội dung không có thật.

Nhiều chat đang hoạt động đồng thời trên cùng một tài khoản; mỗi tài khoản hiện chỉ có một chat đang làm.

### 3. YÊU CẦU CHỨC NĂNG

| Chức năng | Mô tả |
| --- | --- |
| Đăng ký | Tạo tài khoản email + mật khẩu. Mật khẩu hash. |
| Đăng nhập | Xác thực, tạo session. |
| Đăng xuất | Hủy session. |
| Dashboard | Hiển thị danh sách CV của người dùng. |
| Tạo CV bằng form | Form nhập thông tin cá nhân, học vấn, kỹ năng, kinh nghiệm, dự án, mục tiêu. |
| Tạo CV bằng chat | Trò chuyện với AI để AI thu thập thông tin và tạo CV. |
| Xem trước CV | Hiển thị CV theo template đã chọn với dữ liệu hiện có. |
| Chỉnh sửa CV | Mở form điền sẵn dữ liệu cũ để chỉnh sửa. |
| Lưu CV | Lưu dữ liệu JSON vào database. |
| Cập nhật CV | Cập nhật dữ liệu CV sau chỉnh sửa. |
| Xóa CV | Xóa CV khỏi database. |
| Xuất PDF | Tải file PDF từ dữ liệu CV và template. |
| Chatbot AI | Hỗ trợ trò chuyện, thu thập thông tin, tạo JSON CV. |

### 4. KIẾN TRÚC HỆ THỐNG

#### 4.1. Mô hình tổng thể

```text
[Trình duyệt]
│
▼
[Apache + PHP]  ← controller chính
│
├──► [MySQL]       lưu users, templates, cvs, chat_sessions
├──► [Gemini API]  gọi bằng cURL để xử lý ngôn ngữ
└──► [Trình duyệt] xuất PDF qua hộp thoại in của trình duyệt
```

#### 4.2. Vai trò các thành phần

PHP: Điều phối request, xác thực, gọi AI, kiểm tra JSON, truy vấn DB và render template.

AI (Gemini): Chỉ xử lý ngôn ngữ tự nhiên: hiểu câu trả lời, tạo câu hỏi tiếp theo, viết lại câu chữ, tạo JSON CV. Không lưu trạng thái.

MySQL: Lưu thông tin người dùng, danh sách mẫu CV, dữ liệu CV và trạng thái hội thoại trong `chat_sessions`.

HTML/CSS/JS: Giao diện và tương tác phía client.

#### 4.3. Luồng dữ liệu khi dùng form

Người dùng nhập dữ liệu vào form.

JS thu thập, gửi AJAX đến api/save-cv.php.

PHP validate, tạo JSON, lưu vào bảng cvs.

Người dùng xem preview hoặc chỉnh sửa.

#### 4.4. Luồng dữ liệu khi dùng chat AI

Khi mở trang chat, JavaScript gọi `api/chat-session.php` để tải phiên đang làm hoặc tạo phiên mới. Tin nhắn được gửi đến `api/chat.php` cùng session ID và request ID.

PHP kiểm tra quyền sở hữu, lưu tin nhắn người dùng vào `chat_state`, gọi Gemini bằng lịch sử lấy từ database, rồi lưu câu trả lời và trạng thái mới. Vì tin nhắn được lưu trước khi gọi Gemini, nội dung người dùng vẫn còn nếu nhà cung cấp AI lỗi.

Khi AI xác nhận CV đã sẵn sàng, người dùng chọn mẫu và bấm hoàn tất. `api/save-cv.php` kiểm tra phiên chat và lưu CV trong cùng transaction với việc đánh dấu phiên hoàn tất. Tải lại trang sẽ khôi phục cuộc trò chuyện; bắt đầu chat khác cần xác nhận trước.

### 5. CÔNG NGHỆ SỬ DỤNG

| Thành phần | Công nghệ | Lý do |
| --- | --- | --- |
| Frontend | HTML5, CSS3, JavaScript (vanilla) | Đã biết, không cần framework. |
| Backend | PHP 8.x thuần | Đã học, chạy local dễ dàng. |
| Database | MySQL hoặc MariaDB tương thích | Chạy qua Apache/MySQL trong XAMPP. |
| Kết nối DB | PDO | Chống SQL injection. |
| AI | Google Gemini API | Gọi từ PHP bằng cURL; cần API key do người dùng tự cấu hình. |
| PDF hiện tại | Hộp thoại in của trình duyệt | Người dùng chọn Save as PDF; không gọi mPDF. |
| Version control | Git | Quản lý code nhóm. |
| Công cụ test API | Postman | Test endpoint. |

### 6. THIẾT KẾ CƠ SỞ DỮ LIỆU

#### 6.1. Bảng `users` (Quản lý tài khoản)
```sql
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) DEFAULT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    session_version INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Người dùng có thể đổi mật khẩu trong trang tài khoản sau khi đăng nhập. Khôi phục mật khẩu qua email không nằm trong phạm vi phiên bản này.

#### 6.2. Bảng `templates` (Quản lý mẫu CV)
```sql
CREATE TABLE templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    thumbnail VARCHAR(255) DEFAULT NULL,
    description TEXT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 6.3. Bảng `cvs` (Lưu dữ liệu CV)
```sql
CREATE TABLE cvs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    template_id INT DEFAULT 1,
    title VARCHAR(255) DEFAULT 'CV Chưa Đặt Tên',
    data JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (template_id) REFERENCES templates(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

#### 6.4. Bảng `chat_sessions` (Lưu lịch sử & trạng thái hội thoại Chat AI)
```sql
CREATE TABLE chat_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    cv_id INT DEFAULT NULL,
    current_step VARCHAR(50) NOT NULL DEFAULT 'position',
    chat_state JSON NOT NULL,
    status ENUM('in_progress', 'completed') DEFAULT 'in_progress',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_chat_user_status_updated (user_id, status, updated_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (cv_id) REFERENCES cvs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Ghi chú thiết kế:**
- Cột `data` trong bảng `cvs` lưu toàn bộ dữ liệu CV chi tiết dạng JSON để đảm bảo tính linh hoạt tối đa.
- Bảng `templates` cho phép quản lý mẫu CV động thay vì hardcode trong frontend.
- `chat_state` là JSON gồm `conversation`, `collected_data` và `last_request_id`; `current_step`, `status`, `user_id` và `cv_id` là các cột riêng.
- Mỗi tài khoản có tối đa một chat `in_progress`. Chat đang làm hết hạn sau 90 ngày không hoạt động; chat `completed` hết hạn sau 30 ngày.

#### 6.5. Định dạng JSON CV chính thức

Schema JSON dưới đây là hợp đồng dữ liệu dùng chung cho form/JavaScript,
API PHP, database, template và Gemini AI:

```json
{
  "personal": {
    "full_name": "",
    "email": "",
    "phone": "",
    "address": ""
  },
  "objective": "",
  "education": [
    {
      "school": "",
      "major": "",
      "period": "",
      "gpa": ""
    }
  ],
  "skills": [],
  "experience": [
    {
      "company": "",
      "position": "",
      "period": "",
      "description": ""
    }
  ],
  "projects": [
    {
      "name": "",
      "description": "",
      "tech_stack": []
    }
  ],
  "certificates": [
    {
      "name": "",
      "organization": "",
      "year": ""
    }
  ]
}
```

Quy tắc validation tối thiểu:

- `personal.full_name` bắt buộc và không rỗng.
- `personal.email` bắt buộc và phải đúng định dạng email.
- `skills` bắt buộc là mảng và phải có ít nhất một phần tử.
- `phone`, `address`, `objective`, `education`, `experience`, `projects` và
  `certificates` có thể để trống.
- `education`, `experience`, `projects` và `certificates` là mảng object.
- `projects[].tech_stack` là mảng chuỗi.
- `title` và `template_id` là metadata của bản ghi `cvs`, nằm ngoài `data`.

Ví dụ payload gửi đến `api/save-cv.php`:

```json
{
  "title": "CV Nguyễn Văn A - Backend Developer",
  "template_id": 1,
  "data": {
    "personal": {
      "full_name": "Nguyễn Văn A",
      "email": "testuser@gmail.com",
      "phone": "0987654321",
      "address": "Cần Thơ"
    },
    "objective": "Mong muốn trở thành lập trình viên Backend PHP chuyên nghiệp.",
    "education": [],
    "skills": ["PHP", "MySQL", "Git"],
    "experience": [],
    "projects": [],
    "certificates": []
  }
}
```

json

{

"personal": {

"full_name": "Nguyễn Văn A",

"email": "abc@gmail.com",

"phone": "0123456789",

"address": "Cần Thơ"

},

"objective": "Sinh viên CNTT định hướng phát triển Web Backend...",

"education": [

{

"school": "Đại học Cần Thơ",

"major": "Công nghệ thông tin",

"period": "2022 - 2026",

"gpa": "3.2/4.0"

}

],

"skills": ["PHP", "MySQL", "JavaScript", "HTML", "CSS"],

"experience": [

{

"company": "Công ty ABC",

"position": "Thực tập sinh",

"period": "6/2024 - 8/2024",

"description": "Phát triển module quản lý..."

}

],

"projects": [

{

"name": "Website bán hàng",

"description": "Phát triển website bán hàng sử dụng PHP và MySQL.",

"tech_stack": ["PHP", "MySQL", "Bootstrap"]

}

],

"certificates": []

}

Lưu ý: Nếu người dùng không có kinh nghiệm hoặc dự án, mảng tương ứng có thể rỗng.

### 7. API NỘI BỘ

Các endpoint trong `api/` được dùng bởi form, chat và dashboard. Luồng chat hiện tại dùng `chat-session.php`, `chat.php` và `save-cv.php`; xuất PDF dùng hộp thoại in ở `preview.php`.

| Endpoint | Method | Chức năng | Tham số |
| --- | --- | --- | --- |
| api/chat-session.php | GET/POST | Tải/tạo phiên chat; chat mới cần xác nhận | action, confirmed |
| api/chat.php | POST | Gửi tin nhắn tới AI, nhận câu trả lời | session_id, request_id, message |
| api/save-cv.php | POST | Lưu CV từ form hoặc chat đã sẵn sàng | data, template_id, title, chat_session_id |
| api/save-cv.php | POST | Tạo mới hoặc cập nhật CV | id (nếu sửa), data, template_id, title |
| api/delete-cv.php | POST | Xóa CV; yêu cầu đăng nhập | id |
| api/upload-avatar.php | POST | Tải ảnh đại diện lên cho CV | avatar |

API cần đăng nhập trả HTTP 401 với JSON khi phiên hết hạn; riêng thao tác xóa CV từ form chuyển người dùng về đăng nhập.

**Quy ước response JSON:**

json

{

"success": true,

"message": "...",

"data": { ... }

}

### 8. LUỒNG HOẠT ĐỘNG CHI TIẾT

#### 8.1. Đăng ký / Đăng nhập

Form gửi POST đến file PHP (vd: register.php, login.php). Đổi mật khẩu trong trang tài khoản yêu cầu mật khẩu hiện tại và tăng `session_version` để thu hồi các phiên đăng nhập cũ.

PHP kiểm tra, hash mật khẩu bằng password_hash().

Khi thành công, khởi tạo $_SESSION['user_id'].

#### 8.2. Tạo CV bằng form

Trang create-cv-form.php hiển thị form gồm các trường: thông tin cá nhân, mục tiêu, học vấn, kỹ năng, kinh nghiệm, dự án, chứng chỉ.

Người dùng có thể thêm nhiều mục học vấn/kỹ năng/kinh nghiệm/dự án bằng JavaScript.

Khi submit, JS gửi AJAX đến api/save-cv.php với dữ liệu JSON.

PHP lưu vào DB và trả về cv_id.

Sau khi lưu thành công, chuyển hướng về dashboard.php để hiển thị CV vừa lưu trong danh sách của người dùng.

Từ dashboard, người dùng chọn "Xem CV" để mở preview.php?cv_id=<id>. Trang preview hiển thị dữ liệu CV đã lưu và nút "In / Lưu PDF" dùng hộp thoại in của trình duyệt.

#### 8.3. Tạo CV bằng chat AI

Trang create-cv-chat.php hiển thị khung chat.

Khi mở trang, JS gọi `api/chat-session.php` để tải phiên hiện tại hoặc tạo một phiên chat mới.

AI chào và hỏi thông tin từng bước (xem mục 10).

Mỗi lần người dùng gửi tin nhắn, JS gửi đến api/chat.php.

api/chat.php:

Lấy `conversation` và `collected_data` từ `chat_sessions.chat_state`, không từ PHP session.

Thêm tin nhắn người dùng vào conversation.

Gọi Gemini API với system prompt + conversation.

Nhận phản hồi từ AI (câu hỏi tiếp hoặc thông báo đủ thông tin).

Lưu câu trả lời AI và trạng thái mới vào database sau khi nhận phản hồi.

Trả về câu trả lời cho JS.

Khi AI thông báo đã đủ thông tin (hoặc PHP nhận thấy đủ), JS hiển thị nút "Tạo CV".

Người dùng chọn mẫu và bấm hoàn tất → `api/save-cv.php` kiểm tra chat sẵn sàng, lưu CV và đánh dấu phiên chat hoàn tất trong một transaction.

Sau khi lưu thành công, trình duyệt chuyển đến trang preview của CV.

#### 8.4. Chỉnh sửa CV

`edit-cv.php` chuyển tiếp sang `create-cv-form.php?id=...`; trang này đọc CV từ database theo user hiện tại và hiển thị form chỉnh sửa.

Người dùng sửa và submit → gọi `api/save-cv.php` với CV ID hiện có.

#### 8.5. Xóa CV

Từ dashboard, người dùng bấm nút xóa → JS gọi api/delete-cv.php → xóa khỏi DB.

#### 8.6. Xuất PDF

Từ trang preview, nút **Xuất PDF** gọi `window.print()` để mở hộp thoại in. Người dùng chọn **Save as PDF**; ứng dụng hiện không gọi mPDF.

### 9. THIẾT KẾ GIAO DIỆN

#### 9.1. Các trang chính

login.php / register.php: form đăng nhập/đăng ký đơn giản.

dashboard.php: bảng liệt kê CV, nút tạo mới (form hoặc chat), nút xóa/xem/sửa.

create-cv-form.php: form nhập liệu dài.

create-cv-chat.php: khung chat AI.

preview.php: hiển thị CV theo template, có nút chọn template, chỉnh sửa, xuất PDF.

edit-cv.php: form chỉnh sửa.

#### 9.2. Yêu cầu template CV

Template là file PHP chứa HTML/CSS, nhận dữ liệu JSON và hiển thị.

Kiểm tra bản in ở khổ A4 và bảo đảm các nút điều khiển không xuất hiện trong bản PDF.

Mỗi template có 2 phiên bản: một dùng cho preview (có thể dùng CSS hiện đại), một dùng cho PDF (CSS đơn giản). Hoặc dùng chung một CSS đơn giản để tiết kiệm thời gian.

Ban đầu tạo 2–3 template cơ bản.

### 10. TÍCH HỢP AI CHATBOT

#### 10.1. Nhà cung cấp AI

Sử dụng Google Gemini API (miễn phí, có hạn mức).

Gọi qua cURL trong PHP.

Endpoint được cấu hình trong `GEMINI_API_URL` (dựng theo `GEMINI_MODEL`, với danh sách dự phòng `GEMINI_FALLBACK_MODELS`) tại `includes/config.php`; API key được gửi ở header `x-goog-api-key`, không đặt trong URL. Model chính mặc định hiện cấu hình là `gemini-3.8-flash` và model dự phòng là `gemini-3.5-flash-lite`.

#### 10.2. Quản lý trạng thái hội thoại

Trạng thái hội thoại được lưu bền vững trong bảng **`chat_sessions`**; trình duyệt tải lại qua `api/chat-session.php`. Mỗi tài khoản có tối đa một phiên `in_progress`.

Cấu trúc lưu trữ dữ liệu phiên chat:

```json
{
  "conversation": [
    {"role": "user", "text": "...", "request_id": "..."},
    {"role": "model", "text": "...", "request_id": "...", "ready": false, "cv": null}
  ],
  "collected_data": {},
  "last_request_id": "..."
}
```

`current_step`, `status`, `user_id` và `cv_id` là các cột riêng. Chat đang làm được dọn sau 90 ngày không hoạt động; chat hoàn tất được dọn sau 30 ngày. Việc dọn dẹp diễn ra khi người dùng truy cập chat, không cần dịch vụ nền.

#### 10.3. Quy trình phỏng vấn hiện tại

AI xác định vị trí ứng tuyển, thông tin liên hệ, học vấn, kinh nghiệm hoặc dự án và kỹ năng theo câu trả lời của người dùng; mỗi lượt chỉ hỏi một câu chính. Không bắt buộc ứng viên phải có kinh nghiệm, nhưng phải xác nhận ít nhất một kỹ năng có thật trước khi tạo CV. AI chỉ đặt `ready=true` khi người dùng đã xem nội dung tóm tắt và đồng ý tạo CV.

#### 10.4. System Prompt (mẫu)

Bạn là trợ lý tạo CV thông minh. Nhiệm vụ của bạn là trò chuyện với người dùng để thu thập thông tin cần thiết cho CV.

Quy tắc:

- Chỉ sử dụng thông tin người dùng cung cấp, không tự bịa thông tin.

- Hỏi từng bước theo trình tự: họ tên, email, số điện thoại, học vấn, kỹ năng, kinh nghiệm, dự án, mục tiêu.

- Sau mỗi câu trả lời, xác nhận và hỏi bước tiếp theo.

- Khi đã có đủ thông tin bắt buộc (họ tên, email, ít nhất một kỹ năng, và ít nhất một trong hai: kinh nghiệm hoặc dự án), thông báo: "Tôi đã có đủ thông tin. Bạn có muốn tôi tạo CV không?".

- Không hỏi quá 3 lần cùng một câu hỏi.

#### 10.5. Hoàn tất và lưu CV

`api/chat.php` lưu trạng thái CV đã sẵn sàng trong cuộc trò chuyện. `chat.js` cho người dùng chọn mẫu, ảnh đại diện và chứng chỉ, sau đó gửi dữ liệu cùng `chat_session_id` đến `api/save-cv.php`. API kiểm tra phiên chat đã sẵn sàng, lưu CV và đánh dấu phiên hoàn tất trong cùng transaction; phản hồi thành công điều hướng đến `preview.php?id=<id>`.

### 11. XUẤT PDF

> **Cách hoạt động hiện tại:** `preview.php` dựng bản xem trước từ dữ liệu CV và bố cục mẫu trong trang, sau đó `window.print()` mở hộp thoại in để người dùng lưu PDF. Dự án không có endpoint xuất PDF phía máy chủ, bộ template PHP riêng hay thư viện PDF phía máy chủ.

#### 11.1. Lưu PDF

Người dùng chọn **Xuất PDF** tại trang xem trước, sau đó chọn **Save as PDF / Lưu dưới dạng PDF** trong hộp thoại in của trình duyệt. Chất lượng hiển thị phụ thuộc trình duyệt và thiết lập in; ứng dụng không tự tạo hay lưu tệp PDF trên máy chủ.

### 12. BẢO MẬT VÀ GIỚI HẠN HIỆN TẠI

SQL Injection: Luôn dùng PDO prepared statements.

XSS: Dùng `htmlspecialchars()` khi hiển thị dữ liệu và cờ `JSON_HEX_*` khi nhúng JSON vào trang form.

Mật khẩu: Hash bằng password_hash() và kiểm tra bằng password_verify().

API key AI: Không commit lên Git; đặt trong file includes/config.php (đưa vào .gitignore).

Session: Kiểm tra session trước khi cho phép truy cập các trang yêu cầu đăng nhập.

Validate dữ liệu: Kiểm tra required, email hợp lệ, độ dài trước khi lưu.

Lỗi kết nối database được ghi chi tiết vào log máy chủ nhưng chỉ trả thông báo chung cho người dùng. File `includes/config.php` là cấu hình local bị Git bỏ qua; chỉ commit file mẫu không chứa credential.

**Giới hạn cần xử lý trước production:** Các form/API xác thực bằng cookie chưa có CSRF token; đăng nhập, chat và yêu cầu gửi email chưa có rate limit; cấu hình mặc định XAMPP dùng MySQL `root` không mật khẩu và website local chạy HTTP. Không mở website hoặc cổng MySQL ra Internet. Các giới hạn này ít ảnh hưởng khi chỉ demo trên `localhost`, nhưng phải xử lý trước khi triển khai công khai.

### 13. CẤU TRÚC THƯ MỤC CHUẨN HÓA

WebCV_AI/

```text
├── api/                          # Endpoint CV, chat và tải ảnh
├── database_migrations/          # Migration cho database đã tồn tại
├── includes/                     # DB, auth, validation, chat state
│   ├── config.example.php        # Mẫu cấu hình; sao chép thành config.php
│   └── config.php                # Local-only, bị Git bỏ qua
├── public/                       # Trang web, CSS/JS và ảnh tải lên
├── database.sql                  # Schema mới và 8 mẫu CV
├── .htaccess                     # Chặn truy cập file/thư mục nội bộ
├── index.php                     # Chuyển tiếp đến public/home.php
└── README.md                     # Hướng dẫn cài đặt, kiểm thử và bàn giao
```

**Giải thích:**

`public/` chứa các trang người dùng truy cập trực tiếp.

`api/` nhận request từ frontend, trả JSON hoặc xử lý biểu mẫu.

`includes/` nằm ngoài `public/`; `.htaccess` cũng chặn truy cập trực tiếp. File cấu hình có credential chỉ tồn tại local.

`public/preview.php` dựng các bố cục từ dữ liệu CV; không dùng `templates/template*.php`.

### 14. TRẠNG THÁI TRIỂN KHAI

Các chức năng chính đã có trong mã nguồn. Khôi phục mật khẩu qua email không nằm trong phạm vi phiên bản này. Kết quả kiểm thử và các thao tác cần làm thủ công được ghi trong README; xác nhận Gemini thật và thao tác Save as PDF cần thực hiện trên máy demo.

### 15. RỦI RO VÀ BIỆN PHÁP KHẮC PHỤC

| Rủi ro còn lại | Mức độ | Hướng xử lý |
| --- | --- | --- |
| Gemini quota, key hoặc model API không khả dụng | Ảnh hưởng demo AI | Kiểm tra key/quota và model; form CV vẫn là luồng dự phòng. |
| CSRF và thiếu rate limit | Không phù hợp production | Bổ sung bảo vệ CSRF, giới hạn thử đăng nhập/chat trước khi mở công khai. |
| PHP 8.0.30 trong XAMPP hiện tại đã hết hỗ trợ bảo mật | Chỉ demo local; không production | Dùng nhánh PHP còn được hỗ trợ và kiểm thử tương thích trước khi public. |
| In PDF phụ thuộc trình duyệt | Cần thao tác người dùng | Chọn đúng khổ giấy và Save as PDF trong hộp thoại in. |

### 16. HƯỚNG DẪN CÀI ĐẶT VÀ CHẠY LOCAL

Làm theo `README.md` để cài trên XAMPP: đặt checkout dưới `htdocs`, sao chép file cấu hình mẫu, import `database.sql` vào database mới, rồi truy cập thư mục dự án qua `http://localhost/<ten-thu-muc>/`. Apache cần bật `mod_rewrite` và `AllowOverride All`. Không đặt document root trực tiếp vào `public/`; cấu hình repository bảo vệ các file nội bộ tại thư mục gốc.

### 17. KẾT LUẬN

Dự án “Web App Tạo CV bằng Chat AI” là một đồ án khả thi trong khuôn khổ môn học. Với sự kết hợp giữa form truyền thống và chat AI, nhóm có thể linh hoạt trong quá trình phát triển, đảm bảo luôn có sản phẩm hoàn chỉnh ngay cả khi phần AI gặp khó khăn. Kiến trúc PHP controller + AI language brain là điểm nhấn giúp nhóm dễ dàng bảo vệ trước hội đồng.

**PHỤ LỤC (TÙY CHỌN)**

**Gợi ý template CV đơn giản**

html

<!-- Ví dụ minh họa, không phải tệp template trong ứng dụng -->

<!DOCTYPE html>

<html>

<head>

<style>

body { font-family: DejaVu Sans, sans-serif; font-size: 14px; }

.container { width: 100%; max-width: 800px; margin: auto; }

.header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 10px; }

.section { margin-top: 20px; }

.section h2 { background: #f0f0f0; padding: 5px; }

table { width: 100%; border-collapse: collapse; }

td, th { border: 1px solid #ddd; padding: 8px; }

</style>

</head>

<body>

<div class="container">

<div class="header">

<h1><?= htmlspecialchars($data['personal']['full_name']) ?></h1>

<p>Email: <?= htmlspecialchars($data['personal']['email']) ?></p>

<p>Phone: <?= htmlspecialchars($data['personal']['phone']) ?></p>

</div>

<div class="section">

<h2>Mục tiêu nghề nghiệp</h2>

<p><?= nl2br(htmlspecialchars($data['objective'])) ?></p>

</div>

<div class="section">

<h2>Học vấn</h2>

<?php foreach ($data['education'] as $edu): ?>

<p><strong><?= htmlspecialchars($edu['school']) ?></strong> - <?= htmlspecialchars($edu['major']) ?> (<?= htmlspecialchars($edu['period']) ?>)</p>

<?php endforeach; ?>

</div>

<!-- Tương tự cho kỹ năng, kinh nghiệm, dự án -->

</div>

</body>

</html>

Lưu ý: Trong thực tế, bạn nên dùng PHP để render dữ liệu, tránh dùng JS nếu muốn xuất PDF ổn định.
