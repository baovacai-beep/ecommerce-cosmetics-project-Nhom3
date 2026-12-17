# CHANGELOG – BakeMate E-Commerce Platform

Tài liệu tổng hợp trung thực các mốc phát triển chính của dự án **BakeMate** (Nhóm 3 – UEH) đối chiếu trực tiếp từ lịch sử Git & Pull Requests trên nhánh `develop`.

---

## [Final Quality Release – C09] – 2026-12-15
### Hardened / Fixed
- **PR #176 (`C09` – Final Quality Enhancements: Backend Concurrency, Voucher Safety & Storefront UX/A11y):**
  - **`C09-BE-01` (`models/OrderModel.php`):** Khóa và đọc lại `cart_items` được chọn bên trong transaction (`FOR UPDATE` trên MariaDB, tương thích SQLite), đối chiếu snapshot trước/sau khi khóa (ID, sản phẩm, biến thể, `recipe_group_id`, số lượng), trả `HTTP 409` nếu giỏ đã bị tiêu thụ hoặc thay đổi, xóa chính xác theo danh sách ID đã khóa và kiểm tra `rowCount()`.
  - **`C09-BE-02` (`models/OrderModel.php`, `models/ContentModel.php`):** Hoàn đúng 1 lượt `coupons.used_count` cho đơn chưa thanh toán bị hủy hợp lệ đồng nhất trên cả `updateOrderStatus()` và `handleCancelRequest()`, giữ nguyên chính sách an toàn cho đơn đã `paid`, đối chiếu `discount_scope` trong `calculateCouponsDiscount()`, bọc `saveCoupon()` trong transaction có khóa dòng và chặn đổi mã/tái sử dụng mã voucher đã có trong lịch sử `orders`.
  - **`C09-FE-01` (`views/pages/products.php`):** Bổ sung `AbortController` + request sequence guard, kiểm tra `res.ok`/JSON, trạng thái `aria-busy`, lỗi inline + nút **Thử lại** (giữ nguyên bộ lọc/URL/phân trang/dữ liệu khi lỗi), phím `Escape`/`aria-expanded`/trả focus cho Mobile Filter Drawer.
  - **`C09-FE-02` (`views/pages/checkout.php`):** Bổ sung `isSubmitting` guard, nhãn `"Đang xử lý đơn hàng..."`, lỗi inline `aria-live="assertive"` (`novalidate`), `AbortController` + sequence guard chặn đặt hàng khi phí vận chuyển chưa xác nhận/lỗi, phím `Escape` + trả focus cho modal sổ địa chỉ, không tự retry POST khi mất phản hồi.
  - Bổ sung bộ kiểm thử tự động `tests/c09_quality_enhancement_regression.php` (`36/36 PASS` trên SQLite, MariaDB cô lập đa tiến trình và HTTP loopback).
- **PR #174 & PR #175:** Cập nhật tài liệu `REQUIREMENTS.md` và `AI_USAGE_LOG.md` từ các thành viên nhóm.

---

## [Final Release – C07] – 2026-12-14
### Added
- Cập nhật toàn diện [README.md](README.md) phản ánh kiến trúc PHP OOP MVC + MariaDB 34 bảng và hướng dẫn cài đặt Localhost / Hosting thực tế.
- Khởi tạo tệp `CHANGELOG.md` tổng hợp lịch sử phát triển theo Git/PR.
- Chuẩn hóa bộ Bcrypt hash mới cho 4 tài khoản Demo Localhost trong `database/bakemate_schema.sql` và `database/bakemate_hosting.sql` (tách biệt hoàn toàn với tài khoản Hosting).

### Changed / Fixed
- **PR #169 (`fix(database): remove is_super_admin column and align auth queries`):** Loại bỏ cột dư thừa `is_super_admin` khỏi schema SQL và đồng bộ `models/UserModel.php`, `core/DatabaseBootstrap.php`, `database/bakemate_hosting.sql`, `database/setup.php` bảo đảm tương thích cả schema mới lẫn CSDL Hosting hiện hữu.
- **PR #162 (`feat(ui): make footer contact links clickable and use dynamic copyright year`):** Đồng bộ Footer có thể bấm gọi Hotline (`tel:`), gửi Email (`mailto:`) và năm bản quyền tự động lên Hosting.

---

## [Stage 5 – Hosting Production & Payment/AI Integration] – 2026-12-13 → 2026-12-14
### Added / Hardened
- **PR #172 (`C04.1C` – VNPay Sandbox Hardening & Hosting UAT):**
  - Hỗ trợ tên miền cổng VNPay Sandbox mới `https://sandbox.vnpaytest.vn/paymentv2/vpcpay.html` kèm allowlist chống Open Redirect.
  - Xác thực HMAC-SHA512, `vnp_TmnCode`, ngưỡng tối thiểu `5.000 ₫`, giữ `vnpayReturn` hoàn toàn read-only và chỉ cập nhật DB qua `vnpayIpn` (chống trùng `RspCode=02`).
  - Khôi phục luồng mô phỏng cục bộ tách biệt (`vnpayLocalComplete`) bị khóa tuyệt đối trên Hosting.
  - Gắn cứng chế độ Sandbox theo từng đơn (`orders.ewallet_provider`), chặn đơn Sandbox đi vào quy trình giao hàng thật, loại trừ khỏi doanh thu Dashboard và sản phẩm bán chạy, giữ nhãn cảnh báo thử nghiệm sau khi `paid`.
  - Nghiệm thu thực tế trên Hosting `bakemate.alwaysdata.net` (`C04.1C_VNPAY_SANDBOX_ACCEPTED_WITH_EXCEPTIONS`).
- **PR #171 (`C04.1B` – SePay & VietQR Reconciliation Safety):**
  - Gia cố đối soát giao dịch tiền vào từ SePay (MB Bank), khóa cache an toàn và đồng bộ múi giờ CSDL.
  - Nghiệm thu thanh toán thật `9.000 ₫` trên Hosting (`C04.1B_VIETQR_ACCEPTED_WITH_EXCEPTIONS`).
- **PR #170 (`C04.4` – Gemini AI Chatbot Recovery):**
  - Khôi phục và đồng bộ tư vấn Chatbot Hỏi làm bánh theo cấu hình thanh toán thực tế (`provider_used=gemini` trên Hosting, fallback `local_catalog` trên Localhost).
- **PR #164 – #168 (`C05` – Access Control, Merchandising & Staff Hotfix):**
  - Siết chặt ma trận phân quyền Guest/Customer/Staff/Admin (chặn Staff sử dụng giỏ hàng, Recipe-to-Cart và Checkout; tách biệt Wishlist/Reviews/Orders theo đúng chủ sở hữu).
  - Bổ sung bộ lọc Xuất xứ (`PR #161`), chuẩn hóa danh mục nổi bật, sản phẩm bán chạy, ảnh đại diện chính và sửa lỗi reset form danh mục Admin (`PR #167`).

---

## [Stage 4 – Final Functional Polish & PHP OOP MVC Refactor] – 2026-12-08 → 2026-12-12
- **PR #156 (`Final Functional Polish`):**
  - Hoàn thiện sổ địa chỉ nhận hàng (thêm/sửa/xóa/đặt mặc định/đồng bộ Profile & Checkout).
  - Chuyển giao diện hỗ trợ khách hàng của Admin, Staff và Customer thành hộp thoại chat 2 chiều (`contact_messages`, bảng thứ 34), tách biệt ghi chú nội bộ và chống lỗi race-condition khi đổi hội thoại.
  - Hoàn thiện quản lý đa ảnh sản phẩm (tải nhiều ảnh, xem trước, chọn ảnh đại diện, sắp xếp thứ tự, chống xóa nhầm ảnh đang dùng) và quản lý biến thể/tồn kho có lịch sử.
- **PR #155 (`Stage 4B`):** Chuẩn hóa hoàn toàn kiến trúc PHP OOP MVC (loại bỏ 287 tệp legacy tĩnh) và gia cố bảo mật triển khai Hosting.
- **PR #157 – #160:** Dùng chung chính sách thời hạn OTP giữa backend và nội dung email (`OtpPolicy`), fail-closed các cổng thanh toán chưa sẵn sàng, cải thiện modal phản hồi hỗ trợ và bộ lọc ngày trên Admin Dashboard.

---

## [Stage 2 – Stage 3 – Security, Workspaces & Core Storefront] – 2026-11-18 → 2026-12-07
- **PR #147, #149, #150 – #154, #163:** Hoàn thiện Không gian Quản trị Admin V2/V3 và Không gian Nhân viên Staff V2/V3, khóa đồng thời yêu cầu hủy đơn, nâng cấp bảo mật xác thực/vòng đời OTP, hoàn thiện Smart Recipe-to-Cart, Google Maps trang Liên hệ và kiểm thử UX/UI Customer.
- **PR #86, #90, #91, #92:** Tích hợp Provinces Open API v2, PHPMailer Email OTP, Google OAuth (GIS), AI Chatbot Gemini và Cloudflare Turnstile chống bot.
- **PR #60 – #81:** Chuyển đổi từ nguyên mẫu tĩnh sang PHP OOP MVC + CSDL 3NF MySQL/MariaDB (`bakemate_schema.sql`), xây dựng hệ thống Danh mục AJAX, Chi tiết biến thể & hàng lạnh, Thư viện Công thức & Serving Scaler/Pantry/Timer, Giỏ hàng chọn lọc & Voucher cộng dồn, Đặt hàng/Theo dõi đơn 4 bước, Blog, About/Contact/FAQ và Dashboard Admin.

---

## [Stage 1 – Prototype & Design System (Buổi 1 – Buổi 3)] – 2026-11-01 → 2026-11-10
- **PR #18 – #54:** Thiết lập Design System BakeMate, giao diện Responsive 3 màn hình, bộ 21 sản phẩm & ảnh gallery ban đầu, tính năng tìm kiếm/lọc/sắp xếp, chi tiết sản phẩm động, giỏ hàng `localStorage` và đặt hàng COD thử nghiệm.

---

---

## [2026-12-12] – Điều chỉnh cấu trúc đề cương báo cáo

### Changed
- Rà soát và thống nhất lại cấu trúc đề cương báo cáo của dự án BakeMate.
- Giữ nguyên nội dung và cấu trúc Chương 1 và Chương 5; tổ chức lại toàn bộ cách phân chia và sắp xếp nội dung tại Chương 2, Chương 3 và Chương 4.
- Kế thừa và tổng hợp các nội dung từ đề cương cũ, đồng thời sắp xếp lại thứ tự và bổ sung một số mục cần thiết nhằm phù hợp với định hướng báo cáo mới.

### Impact
- Đóng các GitHub Issues cũ thuộc Chương 2, Chương 3 và Chương 4 để tổ chức lại công việc theo cấu trúc mới.
- Tạo lại hệ thống GitHub Issues tương ứng với các mục trong đề cương cập nhật.
- Giữ lại các GitHub Issues thuộc Chương 1 và Chương 5 do nội dung cơ bản vẫn phù hợp.
- Cần rà soát, điều chỉnh và đồng bộ nội dung báo cáo với hệ thống theo dõi công việc trên GitHub.
