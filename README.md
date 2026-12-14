# BakeMate – Website Thương Mại Điện Tử Nguyên Liệu & Dụng Cụ Làm Bánh

> **Môn học:** Phát triển ứng dụng Thương mại điện tử (UEH)  
> **Giảng viên hướng dẫn:** TS. Nguyễn Mạnh Tuấn (`tuannm@ueh.edu.vn`)  
> **Nhóm thực hiện:** Nhóm 3 (Hồ Gia Bảo, Trần Thị Bảo Ngọc, Vũ Ngọc Minh Thư, Nguyễn Thị Hoài Thương, Siu Đen Ny, Dương Thúy Hiền, Trần Lê Như Hậu, Phạm Hoài Thương)  
> **Website Demo trực tuyến (Hosting):** https://bakemate.alwaysdata.net  
> **Kho lưu trữ GitHub:** https://github.com/baovacai-beep/ecommerce-cosmetics-project-Nhom3  
> **Kiến trúc phiên bản cuối kỳ:** PHP 8.1–8.3 OOP MVC + MySQL / MariaDB (34 bảng chuẩn 3NF) + Vanilla ES6 JavaScript

---

## 1. Giới thiệu dự án

**BakeMate** là nền tảng thương mại điện tử chuyên cung cấp nguyên liệu, dụng cụ và phụ kiện làm bánh theo triết lý **"Lấy công thức làm trung tâm" (Smart Recipe-to-Cart)**. Hệ thống hỗ trợ người làm bánh tại nhà chọn đúng quy cách đóng gói vừa đủ dùng (`100g`, `300g`, `500g`, `1kg`), tính toán tự động nguyên liệu theo khẩu phần, quản lý tủ nguyên liệu sẵn có (Pantry), đối soát thanh toán trực tuyến và vận hành kho/đơn hàng đa vai trò.

---

## 2. Kiến trúc hệ thống & Công nghệ

- **Backend:** PHP OOP MVC thuần (không phụ thuộc framework nặng), Front Controller ([index.php](index.php)), bộ định tuyến tập trung ([core/App.php](core/App.php)), lớp kết nối PDO Singleton ([core/Database.php](core/Database.php)), chiến lược thanh toán đa hình (`PaymentMethodInterface`: `CodPayment`, `VietQrPayment`, `EWalletPayment`).
- **Cơ sở dữ liệu:** MySQL `8.0+` / MariaDB `10.4+` chuẩn hóa 3NF gồm **34 bảng**, 2 Stored Procedures khóa giao dịch tồn kho (`sp_adjust_variant_stock`, `sp_cancel_order_restore_stock`), dữ liệu khởi tạo gồm **45 sản phẩm**, **108 biến thể**, **8 công thức**, **8 bài blog** và **2 mã ưu đãi**. Hỗ trợ SQLite fallback cho kiểm thử cô lập cục bộ.
- **Frontend:** HTML5 Semantic, CSS3 Design System BakeMate ([public/css/style.css](public/css/style.css), [public/css/bakemate-workspace.css](public/css/bakemate-workspace.css)), Vanilla ES6 JavaScript AJAX + CSRF Token (`X-CSRF-Token`), Responsive Desktop / Tablet / Mobile.
- **Bảo mật:** RBAC 4 vai trò (`guest`, `customer`, `staff`, `admin`), Bcrypt hash, chống brute-force khóa tạm sau 5 lần sai, `token_version` thu hồi phiên tức thì, CSRF trên mọi thao tác ghi, prepared statements chống SQLi, lọc MIME/kích thước khi tải đa ảnh sản phẩm, bảo vệ tệp nội bộ qua `.htaccess`.

---

## 3. Cấu trúc thư mục thực tế

```text
bakemate/
├── index.php                       # Front Controller & MVC Bootstrap
├── chat.php                        # Endpoint AI Chatbot "Hỏi làm bánh"
├── .htaccess                       # Routing & chặn truy cập .env, config/, core/, models/
├── .env.example                    # Mẫu biến môi trường (không chứa secrets)
├── config/
│   ├── app.php                     # Cấu hình ứng dụng & timezone
│   ├── database.php                # Cấu hình kết nối MySQL/MariaDB & SQLite
│   └── integrations.php            # Cấu hình VietQR, SePay, VNPay, Google OAuth, SMTP, Turnstile, Gemini
├── core/                           # App, Controller, Model, Database, DatabaseBootstrap, Rbac, Csrf,
│                                   # Env, Mailer (+ PHPMailer/), OtpPolicy, GoogleAuthService,
│                                   # TurnstileService, UploadService, ShippingService,
│                                   # VietQrBankService, SePayService, CassoService, VnPayService, ChatbotService
├── controllers/                    # HomeController, ProductController, RecipeController,
│                                   # OrderController, AuthController, StaffController, AdminController
├── models/                         # ProductModel, RecipeModel, OrderModel, UserModel, ContentModel
│   ├── entities/                   # Customer, CodPayment, VietQrPayment, EWalletPayment, ...
│   └── interfaces/                 # PaymentMethodInterface
├── views/
│   ├── layouts/                    # header.php, footer.php, main.php
│   └── pages/                      # home, catalog, product-detail, recipes, recipe-detail,
│                                   # blog, blog-detail, cart, checkout, order-success, orders,
│                                   # profile, contact, about, login, register, forgot-password,
│                                   # staff, admin, vnpay-sandbox
├── public/                         # css/, js/, images/ (sản phẩm, danh mục, công thức, blog, uploads/)
├── database/
│   ├── bakemate_schema.sql         # Schema sạch 34 bảng + dữ liệu khởi tạo cho Localhost
│   ├── bakemate_hosting.sql        # Schema 34 bảng đồng bộ cho Hosting
│   ├── setup.php                   # Script CLI kiểm tra & đồng bộ CSDL cục bộ
│   └── migrations/                 # Lịch sử migration SQL kèm rollback
├── tests/                          # Bộ kiểm thử bảo mật, phân quyền RBAC, OTP, thanh toán & Chatbot
├── docs/                           # ui-design.md, test-report.md, business-workflow.md, competitor-analysis.md
├── README.md                       # Tài liệu tổng quan & hướng dẫn cài đặt (tệp này)
├── CHANGELOG.md                    # Lịch sử phiên bản & các mốc phát triển chính
├── REQUIREMENTS.md                 # Đặc tả yêu cầu chức năng & phi chức năng
├── PROJECT_PLAN.md                 # Kế hoạch & phân công 8 thành viên
├── AGENTS.md                       # Quy ước phối hợp phát triển
└── AI_USAGE_LOG.md                 # Nhật ký sử dụng & phản biện AI
```

---

## 4. Chức năng chính theo 4 vai trò

### Khách vãng lai (Guest)
- Duyệt trang chủ, tìm kiếm sản phẩm không dấu, lọc theo danh mục, khoảng giá, **xuất xứ** và sắp xếp.
- Xem chi tiết sản phẩm (bộ sưu tập nhiều ảnh, quy cách đóng gói, tồn kho thực tế, cảnh báo hàng lạnh/dễ hỏng).
- Đọc Blog, trang Giới thiệu, Liên hệ kèm **Google Maps tương tác** và hộp thoại **AI Chatbot Hỏi làm bánh**.
- Sử dụng **Smart Recipe-to-Cart** (điều chỉnh khẩu phần Serving Scaler, tính gói cần mua, lưu tủ nguyên liệu Pantry, bấm giờ làm bánh) và thêm vào giỏ tạm.

### Khách hàng (Customer)
- Đăng ký xác thực **Email OTP** (bảo vệ Cloudflare Turnstile), đăng nhập Email/SĐT hoặc **Google OAuth (GIS)**, quên mật khẩu qua OTP.
- Quản lý **Sổ địa chỉ nhận hàng** (thêm, sửa, xóa có xác nhận, đặt mặc định, đồng bộ giữa Hồ sơ & Checkout và tự tính lại khu vực/phí vận chuyển).
- Yêu thích sản phẩm & công thức, đánh giá sản phẩm/công thức.
- Giỏ hàng phân nhóm mua lẻ & combo công thức, áp dụng cộng dồn **Voucher sản phẩm + Voucher vận chuyển** (ví dụ `CHAOBANMOI`), thanh toán **COD / VietQR / VNPay Sandbox (tài khoản QA allowlist)**, theo dõi trạng thái đơn hàng 4 bước & gửi yêu cầu hủy đơn.
- **Nhắn tin hỗ trợ khách hàng 2 chiều** ngay trong Hồ sơ/Liên hệ (tách biệt hoàn toàn ghi chú nội bộ của nhân viên).

### Nhân viên (Staff)
- Không gian vận hành riêng (`?c=staff&a=index`): xử lý đơn hàng theo vòng đời trạng thái chuẩn.
- Điều chỉnh tồn kho (nhập hàng, tăng/giảm) có ghi chú lý do và lưu lịch sử biến động tồn kho, ngăn tồn kho âm.
- Xử lý hội thoại hỗ trợ khách hàng dạng hộp thoại chat trực quan (tin khách bên trái, tin nhân viên bên phải, phân biệt ghi chú nội bộ).
- Tuân thủ chặt phân quyền RBAC: Staff không được đặt hàng/Checkout và không vào trang Quản trị Admin.

### Quản trị viên (Admin)
- **Dashboard thống kê** doanh thu thực tế, đơn hàng, sản phẩm bán chạy, danh mục (tự động loại trừ các giao dịch thử nghiệm VNPay Sandbox khỏi doanh thu thật và sản phẩm bán chạy).
- Quản lý toàn diện: **Sản phẩm** (đầy đủ thông tin, tải/xóa/chọn ảnh đại diện/sắp xếp nhiều ảnh), **Biến thể & giá bán**, **Kho hàng**, **Đơn hàng** (chặn đơn VNPay Sandbox đi vào quy trình giao hàng thật), **Voucher**, **Công thức**, **Blog**, **Hội thoại hỗ trợ khách hàng**, **Tài khoản & phân quyền**, **Nhật ký bảo mật**.

---

## 5. Tích hợp dịch vụ ngoài & Phân tách Local vs Hosting

| Tích hợp | Trạng thái trên Localhost (sau cài đặt sạch không API key) | Trạng thái trên Hosting (`bakemate.alwaysdata.net`) |
|---|---|---|
| **Thanh toán COD** | Hoạt động ngay 100% | Hoạt động ngay 100% (đã nghiệm thu) |
| **VietQR + SePay (MB Bank)** | Ẩn an toàn (`fail-closed`) cho đến khi cấu hình `VIETQR_*`, `VIETQR_RECEIVER_CONFIRMED=1` và `SEPAY_*` | Đã cấu hình & nghiệm thu thực tế (giao dịch thật `9.000 ₫`, Polling đối soát tự động PASS, Webhook trả HTTP `200`) |
| **VNPay Sandbox** | Ẩn an toàn; có thể bật `BAKEMATE_LOCAL_DEMO=1` để thử mô phỏng cục bộ `vnpayLocalComplete` | Đã cấu hình & nghiệm thu với cổng chính thức `sandbox.vnpaytest.vn` (chỉ mở cho tài khoản trong `VNPAY_SANDBOX_ALLOWED_EMAILS`, IPN thực từ `VNPAY GATEWAY/2.0` trả HTTP `200`, Return URL read-only, chống trùng `RspCode=02`, cô lập doanh thu & giao hàng) |
| **AI Chatbot (Gemini API)** | Hoạt động ngay ở chế độ fallback `local_catalog` | Đã cấu hình `GEMINI_API_KEY` (`provider_used=gemini`) |
| **Google OAuth (GIS)** | Ẩn/báo chưa cấu hình an toàn nếu chưa có `GOOGLE_CLIENT_ID` | Đã cấu hình `GOOGLE_CLIENT_ID` trên HTTPS, xác thực `aud/azp/iss/exp/sub/email_verified` |
| **Email OTP (SMTP)** | Fail-closed; bật `BAKEMATE_LOCAL_DEMO=1` nếu muốn hiển thị `dev_otp_preview` khi thử cục bộ | Đã cấu hình `smtp-bakemate.alwaysdata.net:587` (STARTTLS reachable, TTL 5p/10p, cooldown 60s, khóa sau 5 lần sai) |
| **Cloudflare Turnstile** | Tự bỏ qua ở local khi chưa điền key | Đã kích hoạt trên trang Đăng ký (`TURNSTILE_SITE_KEY` & `TURNSTILE_SECRET_KEY`) |

---

## 6. Hướng dẫn cài đặt & khởi chạy trên Localhost (Đã kiểm thử sạch)

### Yêu cầu môi trường
- **PHP `8.1` – `8.3`** *(khuyến nghị **PHP 8.3** giống môi trường Hosting; trên PHP 8.5 CLI có cảnh báo `Deprecated: PDO::MYSQL_ATTR_INIT_COMMAND` tại `core/Database.php:79`, không ảnh hưởng chạy Web trên PHP 8.3)*.
- **MySQL `8.0+`** hoặc **MariaDB `10.4+`** (có sẵn trong XAMPP).
- **PHP Extensions:** `pdo_mysql`, `mbstring`, `openssl`, `curl`, `json`, `fileinfo`.

### Các bước cài đặt (khuyến nghị chạy qua XAMPP Apache + MySQL/MariaDB)

> [!WARNING]
> Tệp `database/bakemate_schema.sql` có chứa `DROP TABLE IF EXISTS`. **Chỉ import vào CSDL Local dành riêng cho đồ án (`db_bakemate`)** — tuyệt đối **không** import vào Hosting hoặc CSDL đang chứa dữ liệu cần bảo toàn.

1. **Giải nén mã nguồn** vào thư mục webroot của XAMPP (ví dụ `C:\xampp\htdocs\bakemate`).
2. **Bật Apache và MySQL** trong XAMPP Control Panel.
3. **Import cơ sở dữ liệu sạch (34 bảng):**
   - **Cách A – phpMyAdmin (khuyến nghị):** Mở `http://localhost/phpmyadmin` -> chọn tab **Import** -> chọn tệp `database/bakemate_schema.sql` -> nhấn **Go**.
   - **Cách B – Windows PowerShell:**
     ```powershell
     Get-Content -Raw -Encoding UTF8 database\bakemate_schema.sql | C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4
     ```
   - **Cách C – Windows Command Prompt (CMD):**
     ```cmd
     C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database\bakemate_schema.sql
     ```
4. **Tạo tệp `.env` từ `.env.example`:**
   ```powershell
   Copy-Item .env.example .env
   ```
   Kiểm tra các giá trị cơ bản trong `.env` cho Localhost:
   ```ini
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost/bakemate
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=db_bakemate
   DB_USER=root
   DB_PASS=
   ```
5. *(Tùy chọn)* Chạy `C:\xampp\php\php.exe database\setup.php` để kiểm tra kết nối CSDL và xác nhận 4 tài khoản mẫu đã sẵn sàng.
6. **Mở website qua XAMPP Apache (ưu tiên):**
   - Truy cập `http://localhost/bakemate/`. Chạy qua Apache bảo đảm áp dụng đầy đủ `.htaccess` (chặn truy cập trực tiếp `.env`, `config/`, `core/`, `models/`).
   - *(Tùy chọn kiểm thử cục bộ)* Có thể chạy `C:\xampp\php\php.exe -S 127.0.0.1:8080` và truy cập `http://127.0.0.1:8080/` (đặt `APP_URL=http://127.0.0.1:8080`). **Lưu ý bảo mật:** PHP built-in server **không áp dụng `.htaccess`**, chỉ dùng cho kiểm thử loopback cô lập (`127.0.0.1`), không dùng để công khai website hoặc chạy với credentials thật.

---

## 7. Tài khoản Demo & Cách thiết lập

Để bảo đảm an toàn bảo mật, mật khẩu plaintext của các tài khoản **không** lưu trong mã nguồn hay GitHub. Bộ 4 tài khoản mẫu Localhost đã được tạo sẵn với Bcrypt hash hợp lệ trong [database/bakemate_schema.sql](database/bakemate_schema.sql):

| Vai trò | Email (Localhost Seed) | Phạm vi kiểm thử |
|---|---|---|
| **Guest** | *(Không cần đăng nhập)* | Duyệt sản phẩm, công thức, blog, giỏ hàng tạm, Chatbot |
| **Customer** | `khachhang@bakemate.vn` | Sổ địa chỉ, Wishlist, Recipe-to-Cart, Giỏ hàng, Checkout COD, Theo dõi đơn, Chat 2 chiều |
| **Staff** | `staff@bakemate.vn` | Xử lý đơn hàng, Điều chỉnh tồn kho có lịch sử, Chat hỗ trợ khách (chặn Checkout & Admin) |
| **Admin (1)** | `superadmin@bakemate.vn` *(role = `admin`)* | Toàn quyền Trung tâm quản trị Admin |
| **Admin (2)** | `admin@bakemate.vn` *(role = `admin`)* | Toàn quyền Trung tâm quản trị Admin |

- **Mật khẩu bộ tài khoản Demo Localhost:** Được cung cấp riêng trong **Phiếu bàn giao tài khoản Demo dành cho Giảng viên** đi kèm hồ sơ nộp bài (tách biệt hoàn toàn với tài khoản Hosting).
- **Tài khoản trên Hosting (`https://bakemate.alwaysdata.net`):** Sử dụng bộ tài khoản tách biệt hoàn toàn với Localhost (`qa.vnpay@example.com` dành riêng cho kiểm thử VNPay Sandbox `0 ₫`, `staff.qa@example.com` cho vai trò Staff, và tài khoản Admin do nhóm trưởng quản lý riêng).

---

## 8. Các ngoại lệ UAT & Giới hạn đã ghi nhận trung thực

1. **VietQR + SePay (`C04.1B` – `ACCEPTED_WITH_EXCEPTIONS`):** Đối soát tự động qua SePay Polling đã đạt với giao dịch thật `9.000 ₫` (`#BM-E39CAECD04E8`), Webhook xác thực API Key trả HTTP `200`; riêng kịch bản Webhook độc lập tự chốt đơn `pending` (khi tắt Polling) chưa chạy bằng giao dịch tiền thật thứ hai.
2. **VNPay Sandbox (`C04.1C` – `ACCEPTED_WITH_EXCEPTIONS`):** Thanh toán thành công bằng thẻ test NCB + IPN thực từ `VNPAY GATEWAY/2.0` (HTTP `200`, `gateway=vnpay_sandbox_ipn`) + Return URL read-only + chống trùng `RspCode=02` + hủy thanh toán mã `24` + cô lập doanh thu/giao hàng đều đạt; riêng ca nhập sai OTP trên cổng NCB Sandbox bị cổng từ chối trực tiếp tại form OTP (`"OTP không đúng"`) mà không tự đẩy callback thất bại riêng về BakeMate.
3. **Google OAuth & Email OTP (`C06`):** Cấu hình Hosting (`GOOGLE_CLIENT_ID`, `SMTP :587` reachable, Cloudflare Turnstile đang bật) và các chính sách bảo mật (TTL, cooldown, khóa 5 lần sai, chống tạo trùng, chống leo thang quyền) đã được kiểm chứng cục bộ; lượt đăng nhập Google & nhận OTP qua hộp thư QA trên Hosting yêu cầu thao tác trực tiếp bởi người dùng thật (không tự vượt Turnstile/Google Login).
4. **Tương thích PHP 8.5 CLI:** Tại [core/Database.php](core/Database.php#L79), hằng số `PDO::MYSQL_ATTR_INIT_COMMAND` phát sinh cảnh báo `Deprecated` trên PHP 8.5 CLI (không ảnh hưởng PHP 8.3 Web trên Hosting và XAMPP).

---

## 9. Tài liệu dự án liên quan

- [REQUIREMENTS.md](REQUIREMENTS.md) – Đặc tả yêu cầu chức năng & phi chức năng.
- [PROJECT_PLAN.md](PROJECT_PLAN.md) – Kế hoạch thực hiện và phân công 8 thành viên.
- [CHANGELOG.md](CHANGELOG.md) – Nhật ký các phiên bản và thay đổi chính qua các giai đoạn.
- [AI_USAGE_LOG.md](AI_USAGE_LOG.md) – Nhật ký sử dụng và kiểm chứng đầu ra AI.
- [docs/test-report.md](docs/test-report.md) – Báo cáo kiểm thử và kịch bản nghiệm thu.
- [docs/ui-design.md](docs/ui-design.md) & [docs/business-workflow.md](docs/business-workflow.md) – Thiết kế giao diện & quy trình nghiệp vụ.
