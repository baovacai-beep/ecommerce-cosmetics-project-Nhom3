# Thiết kế lại không gian quản trị BakeMate

## Các tệp sửa
- `views/pages/admin.php`: sidebar, tổng quan, KPI, điều hướng 9 khu vực hiện có, bộ lọc sản phẩm và đơn hàng.
- `views/pages/staff.php`: sidebar nhân viên, thống kê, vùng công việc, bộ lọc đơn.
- `views/layouts/header.php`: chỉ tải CSS giao diện quản trị tại hai trang Admin/Staff và gắn class cho body.
- `css/bakemate-workspace.css`: hệ thống thiết kế responsive theo nhận diện BakeMate, sử dụng logo dự án gốc `images/logo.jpg`.

## Bảo toàn nghiệp vụ
- Không thay đổi controller/model/router/RBAC/CSRF hay endpoint JSON.
- Giữ tất cả chức năng đang có: đơn hàng, hoàn kho, sản phẩm, công thức, voucher, blog, đánh giá, liên hệ, chatbot, tài khoản và nhật ký.
- Admin thường không thấy mục quản lý tài khoản cấp cao trong menu; kiểm soát quyền thực tế vẫn phải do Backend phụ trách.
- Khu vực Staff giữ chức năng cập nhật tồn kho và xác nhận thanh toán đang tồn tại trong mã gốc, dù đặc tả đề xuất giới hạn Staff chặt hơn. Cần quyết định quyền thao tác ở Backend trước khi triển khai sản phẩm thực.

## Chạy thử
1. Thiết lập `.env` dựa theo `.env.example` và cấu hình MySQL như README dự án.
2. Chạy website qua PHP web server/Apache theo chỉ dẫn dự án.
3. Đăng nhập Super Admin/Admin để truy cập `?c=admin&a=index`, Staff vào `?c=staff&a=index`.
4. Thử chuyển các mục sidebar, tìm kiếm đơn hàng/sản phẩm, mở form, cập nhật trạng thái; so sánh trên desktop và điện thoại.

## Giới hạn
- Chưa chạy end-to-end với cơ sở dữ liệu/môi trường server cấu hình thực tế.
- Bộ lọc mới là bộ lọc client-side trên dữ liệu trang đã tải.
- Những phần [Đề xuất bổ sung] trong đặc tả chưa có Backend được giữ ở mức định hướng; không giả lập thành chức năng thật.
- `admin.html` là giao diện client-side cũ tách khỏi khu vực PHP; bản lần này ưu tiên đường dẫn quản trị chính thức `?c=admin&a=index`.
