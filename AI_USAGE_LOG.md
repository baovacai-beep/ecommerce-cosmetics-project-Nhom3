
# AI USAGE LOG – NHẬT KÝ SỬ DỤNG TRÍ TUỆ NHÂN TẠO

## Dự án BakeMate – Nền tảng cung cấp nguyên liệu và dụng cụ làm bánh theo công thức

| Thông tin | Nội dung |
|---|---|
| Trường | Đại học Kinh tế Thành phố Hồ Chí Minh (UEH) |
| Học phần | Phát triển ứng dụng Thương mại điện tử |
| Giảng viên hướng dẫn | TS. Nguyễn Mạnh Tuấn |
| Nhóm thực hiện | Nhóm 03 |
| Tên dự án | BakeMate |
| Thời gian thực hiện | Học kỳ cuối năm 2026 |
| Công cụ AI | ChatGPT, Gemini, Google Antigravity |
| Tài liệu đối chiếu | Phụ lục H – Khai báo sử dụng công cụ trí tuệ nhân tạo |

---

## MỤC LỤC

1. [Mục đích và phạm vi sử dụng AI](#1-mục-đích-và-phạm-vi-sử-dụng-ai)
2. [Công cụ AI và thành viên sử dụng](#2-công-cụ-ai-và-thành-viên-sử-dụng)
3. [Quy trình sử dụng và kiểm chứng AI](#3-quy-trình-sử-dụng-và-kiểm-chứng-ai)
4. [Giai đoạn 1 – Phân tích yêu cầu nghiệp vụ](#4-giai-đoạn-1--phân-tích-yêu-cầu-nghiệp-vụ)
5. [Giai đoạn 2 – Thiết kế và phát triển giao diện](#5-giai-đoạn-2--thiết-kế-và-phát-triển-giao-diện)
6. [Giai đoạn 3 – Phát triển chức năng JavaScript](#6-giai-đoạn-3--phát-triển-chức-năng-javascript)
7. [Giai đoạn 4 – Phát triển Full-stack và hoàn thiện hệ thống](#7-giai-đoạn-4--phát-triển-full-stack-và-hoàn-thiện-hệ-thống)
8. [Tổng hợp phạm vi sử dụng AI theo thành viên](#8-tổng-hợp-phạm-vi-sử-dụng-ai-theo-thành-viên)
9. [Tổng hợp phản biện và quyết định của nhóm](#9-tổng-hợp-phản-biện-và-quyết-định-của-nhóm)
10. [Nguyên tắc kiểm chứng và bảo mật](#10-nguyên-tắc-kiểm-chứng-và-bảo-mật)
11. [Cam kết về tính trung thực học thuật](#11-cam-kết-về-tính-trung-thực-học-thuật)
12. [Kết luận](#12-kết-luận)

---

# 1. Mục đích và phạm vi sử dụng AI

Trong quá trình thực hiện đồ án BakeMate, nhóm sử dụng các công cụ trí tuệ nhân tạo nhằm hỗ trợ tiếp cận kiến thức chuyên môn, tham khảo giải pháp kỹ thuật, phân tích yêu cầu nghiệp vụ, thiết kế giao diện, phát triển mã nguồn, kiểm thử chức năng và hoàn thiện tài liệu dự án.

Phạm vi sử dụng AI bao gồm:

- Tham khảo kiến thức về thương mại điện tử và mô hình kinh doanh B2C.
- Phân tích yêu cầu và phản biện các chức năng được đề xuất.
- Tham khảo cách xây dựng Use Case và quy trình nghiệp vụ.
- Gợi ý bố cục và nguyên tắc thiết kế UI/UX.
- Tham khảo, giải thích và rà soát mã nguồn.
- Hỗ trợ phân tích nguyên nhân lỗi trong quá trình lập trình.
- Tham khảo kiến trúc MVC và thiết kế cơ sở dữ liệu.
- Tìm hiểu tài liệu tích hợp API và dịch vụ bên thứ ba.
- Gợi ý kịch bản kiểm thử và trường hợp ngoại lệ.
- Hỗ trợ tổ chức, biên tập và rà soát tài liệu dự án.

AI được sử dụng như công cụ hỗ trợ. Nhóm chịu trách nhiệm lựa chọn giải pháp, kiểm tra kết quả, điều chỉnh mã nguồn và xác định phạm vi triển khai phù hợp với yêu cầu học phần.

Nhật ký này được xây dựng nhằm minh bạch hóa phạm vi sử dụng AI và hỗ trợ đối chiếu với quá trình thực hiện đồ án.

Các prompt trong nhật ký được trình bày dưới dạng tóm tắt. Những nội dung thuộc bảng tổng hợp nhiệm vụ cuối kỳ không được xem là các phiên hội thoại AI độc lập nếu chưa có lịch sử sử dụng tương ứng.

---

# 2. Công cụ AI và thành viên sử dụng

## 2.1. Công cụ AI được sử dụng

| STT | Công cụ | Nhà phát triển | Phạm vi sử dụng |
|---|---|---|---|
| 1 | ChatGPT | OpenAI | Tham khảo kiến thức, phân tích nghiệp vụ, giải thích mã nguồn, đề xuất hướng xử lý lỗi và biên tập tài liệu. |
| 2 | Gemini | Google | Phản biện yêu cầu, tham khảo phương án thiết kế, đối chiếu giải pháp kỹ thuật và rà soát nội dung. |
| 3 | Google Antigravity | Google | Hỗ trợ một số nhiệm vụ phát triển hệ thống, tra cứu mã nguồn, nhận diện lỗi và đề xuất hoặc thực hiện thay đổi kỹ thuật theo yêu cầu của nhóm. |

Việc sử dụng từng công cụ phụ thuộc vào nhiệm vụ và nhu cầu thực tế của thành viên.

## 2.2. Phân công sử dụng AI theo thành viên

| STT | Thành viên | Công cụ khai báo | Phạm vi công việc chính |
|---|---|---|---|
| 1 | Siu Đen Ny | ChatGPT, Gemini | Phân tích nghiệp vụ, thiết kế Mobile, tích hợp website, nghiên cứu API và tổng hợp nhật ký AI. |
| 2 | Phạm Hoài Thương | ChatGPT, Gemini | Phương pháp nghiên cứu, thiết kế Desktop, đặc tả quản trị, nghiên cứu API và kiểm thử. |
| 3 | Hồ Gia Bảo | ChatGPT, Gemini, Google Antigravity | Phát triển mã nguồn, JavaScript, tích hợp chức năng, thanh toán và Hosting. |
| 4 | Trần Lê Như Hậu | ChatGPT, Gemini | Use Case, thiết kế Mobile, ERD, cơ sở dữ liệu, Recipe-to-Cart và đánh giá hệ thống. |
| 5 | Nguyễn Thị Hoài Thương | ChatGPT, Gemini, Google Antigravity | Thiết kế Desktop, Backend, cơ sở dữ liệu, xác thực và tích hợp API. |
| 6 | Dương Thuý Hiền | ChatGPT, Gemini, Google Antigravity | Phân tích website tham khảo, Backend, Hosting, API vận chuyển và chatbot. |
| 7 | Trần Thị Bảo Ngọc | ChatGPT, Gemini | Phân tích yêu cầu, thiết kế Desktop, ERD, khảo sát và quản lý Issues. |
| 8 | Vũ Ngọc Minh Thư | ChatGPT, Gemini | Phân tích website tham khảo, đặc tả giao diện quản trị và rà soát UI/UX. |

Phạm vi công cụ theo từng thành viên được tổng hợp từ bảng khai báo cuối kỳ và cần được thành viên tương ứng xác nhận trước khi công bố chính thức.

---

# 3. Quy trình sử dụng và kiểm chứng AI

## 3.1. Bước 1 – Xác định vấn đề

Thành viên xác định nội dung cần nghiên cứu hoặc vấn đề cần xử lý dựa trên nhiệm vụ được phân công, yêu cầu nghiệp vụ và tình trạng phát triển hiện tại của BakeMate.

## 3.2. Bước 2 – Cung cấp ngữ cảnh và yêu cầu

Nhóm cung cấp cho công cụ AI những thông tin cần thiết về dự án, chức năng, cấu trúc hệ thống, công nghệ sử dụng và các giới hạn triển khai.

Đối với vấn đề kỹ thuật, yêu cầu có thể bao gồm đoạn mã liên quan, thông báo lỗi, dữ liệu đầu vào hoặc kết quả mong đợi.

## 3.3. Bước 3 – Tiếp nhận và phân tích đề xuất

Thành viên xem xét phản hồi của AI, xác định những nội dung phù hợp và những vấn đề cần tiếp tục kiểm chứng.

ChatGPT và Gemini có thể được sử dụng để tham khảo các phương án khác nhau hoặc phản biện những đề xuất chưa phù hợp.

## 3.4. Bước 4 – Thảo luận và lựa chọn phương án

Nhóm đánh giá các đề xuất dựa trên:

- Mục tiêu kinh doanh của BakeMate.
- Yêu cầu của giảng viên.
- Phạm vi phát triển website.
- Tính khả thi về mặt kỹ thuật.
- Nguồn lực và thời gian thực hiện.
- Khả năng tích hợp với hệ thống hiện tại.

Những đề xuất không phù hợp được loại bỏ hoặc chuyển sang định hướng phát triển trong tương lai.

## 3.5. Bước 5 – Kiểm tra và chỉnh sửa

Thành viên trực tiếp rà soát nội dung, kiểm tra mã nguồn, điều chỉnh logic nghiệp vụ và đối chiếu với kết quả triển khai.

Đối với mã nguồn được AI hỗ trợ, thành viên có trách nhiệm hiểu nguyên lý hoạt động và kiểm tra ảnh hưởng đối với các chức năng liên quan.

## 3.6. Bước 6 – Kiểm thử và ghi nhận

Các thay đổi được kiểm tra trên môi trường phát triển hoặc môi trường triển khai phù hợp.

Nhóm ghi nhận nội dung đã áp dụng, những vấn đề chưa được xử lý và các minh chứng tương ứng trong báo cáo, tài liệu dự án hoặc lịch sử phát triển trên GitHub.

---

# 4. GIAI ĐOẠN 1 – PHÂN TÍCH YÊU CẦU NGHIỆP VỤ

## AI-001. Phân tích yêu cầu dự án BakeMate

### Công cụ AI

ChatGPT.

### Mục đích sử dụng

Hỗ trợ phân tích yêu cầu nghiệp vụ, xác định các chức năng cần thiết và đề xuất phạm vi phát triển website thương mại điện tử BakeMate.

### Prompt chính (tóm tắt)

Nhóm cung cấp thông tin về mô hình kinh doanh BakeMate, nhóm khách hàng mục tiêu, những khó khăn trong việc chuẩn bị nguyên liệu làm bánh và các website tham khảo.

AI được yêu cầu hỗ trợ xác định:

- Mục tiêu và phạm vi dự án.
- Các nhóm người dùng.
- Danh sách chức năng cần thiết.
- Quy trình nghiệp vụ chính.
- Yêu cầu phi chức năng.
- Mức độ ưu tiên của từng chức năng.
- Rủi ro và giới hạn triển khai.

### Kết quả AI đề xuất

- Đề xuất mô hình người dùng gồm Guest, Customer và Admin.
- Hệ thống hóa các chức năng thương mại điện tử cơ bản.
- Đề xuất quy trình mua nguyên liệu theo công thức.
- Gợi ý chức năng điều chỉnh khẩu phần và tính định lượng.
- Đề xuất lựa chọn quy cách đóng gói và gợi ý dụng cụ làm bánh.
- Phân loại các chức năng theo mức độ ưu tiên.

### Phản biện và kiểm chứng

Một số đề xuất chưa làm rõ quy tắc quy đổi định lượng, kiểm tra tồn kho và xử lý các trường hợp đặt hàng không hợp lệ.

Một số chức năng nâng cao có thể vượt quá phạm vi triển khai ban đầu.

### Quyết định của nhóm

Nhóm lựa chọn Recipe-to-Cart làm chức năng đặc trưng của BakeMate, kết hợp với các nghiệp vụ thương mại điện tử cơ bản.

Các chức năng phức tạp được xem xét triển khai theo tiến độ phát triển của dự án.

### Nội dung sinh viên kiểm tra và chỉnh sửa

Rà soát danh sách chức năng, điều chỉnh phạm vi dự án và xác định mức độ ưu tiên dựa trên yêu cầu học phần.

### Người kiểm tra

Siu Đen Ny.

### Tài liệu đối chiếu

- `REQUIREMENTS.md`
- Nội dung phân tích nghiệp vụ trong báo cáo.

---

## AI-002. Phản biện yêu cầu dự án

### Công cụ AI

Gemini.

### Mục đích sử dụng

Đánh giá các yêu cầu do ChatGPT đề xuất, nhận diện những điểm thiếu sót, chưa rõ ràng hoặc vượt quá phạm vi dự án.

### Prompt chính (tóm tắt)

Nhóm cung cấp mô tả dự án, khách hàng mục tiêu, kết quả tham khảo website và danh sách chức năng được đề xuất.

Gemini được yêu cầu đánh giá tính cần thiết, khả năng triển khai, tính đầy đủ của nghiệp vụ và các rủi ro có thể phát sinh.

### Kết quả AI đề xuất

- Làm rõ công thức quy đổi định lượng theo khẩu phần.
- Xác định quy tắc lựa chọn quy cách đóng gói.
- Cho phép bỏ chọn nguyên liệu hoặc dụng cụ đã có sẵn.
- Bổ sung kiểm tra tồn kho và thông tin đặt hàng.
- Xem xét các trường hợp dữ liệu không hợp lệ.
- Làm rõ quyền hạn của các nhóm người dùng.

### Phản biện và kiểm chứng

Các đề xuất cần được đánh giá dựa trên mục tiêu của BakeMate, thời gian thực hiện và khả năng triển khai của nhóm.

### Quyết định của nhóm

Nhóm giữ lại những chức năng trực tiếp phục vụ quy trình mua hàng theo công thức.

COD được xác định là phương thức thanh toán cơ bản trong giai đoạn đầu. Các phương thức thanh toán và dịch vụ tích hợp khác được xem xét theo tiến độ thực hiện.

### Nội dung sinh viên kiểm tra và chỉnh sửa

Điều chỉnh yêu cầu chức năng, bổ sung các điều kiện xử lý nghiệp vụ và hoàn thiện phạm vi phát triển.

### Người kiểm tra

Trần Thị Bảo Ngọc.

### Tài liệu đối chiếu

- `REQUIREMENTS.md`
- Danh sách yêu cầu chức năng.
- Sơ đồ và quy trình nghiệp vụ.

---

# 5. GIAI ĐOẠN 2 – THIẾT KẾ VÀ PHÁT TRIỂN GIAO DIỆN

## AI-003. Lập kế hoạch triển khai giao diện

**Công cụ AI:** Gemini.

**Mục đích:** Tham khảo cách tổ chức kế hoạch phát triển giao diện HTML/CSS và xác định các nhiệm vụ cần ưu tiên.

**Prompt chính (tóm tắt):** Đề xuất lộ trình xây dựng bốn trang HTML, xác định thành phần giao diện dùng chung, cách tổ chức CSS, hình ảnh, tiêu chí hoàn thành và các rủi ro khi tích hợp.

**Kết quả AI đề xuất:**

- Xây dựng `index.html`, `products.html`, `product-detail.html` và `about.html`.
- Thống nhất header, footer, menu, bảng màu và font chữ.
- Xây dựng danh sách tối thiểu tám sản phẩm.
- Kiểm tra liên kết, hình ảnh và khả năng responsive.

**Phản biện:** Kế hoạch cần giới hạn trong yêu cầu của Buổi 2; các chức năng động không được xem là đã hoàn thành chỉ vì có giao diện minh họa.

**Quyết định của nhóm:** Tập trung vào bốn trang HTML bắt buộc, sử dụng một file CSS chung và phân công nhiệm vụ theo đầu ra cụ thể.

**Sinh viên kiểm tra và chỉnh sửa:** Điều chỉnh kế hoạch theo thời gian thực hiện và khả năng phối hợp của các thành viên.

**Người kiểm tra:** Trần Thị Bảo Ngọc.

**Tài liệu đối chiếu:** Bảng kế hoạch, bảng phân công nhiệm vụ và tài liệu Buổi 2.

---

## AI-004. Rà soát cấu trúc thư mục dự án

**Công cụ AI:** ChatGPT.

**Mục đích:** Tham khảo cách tổ chức mã nguồn và tài nguyên trước khi tích hợp giao diện.

**Prompt chính (tóm tắt):** Đánh giá cấu trúc thư mục gồm bốn file HTML, `css/style.css`, `images/`, `docs/ui-design.md` và `README.md`; đề xuất quy ước đặt tên, đường dẫn tương đối và cách hạn chế xung đột CSS.

**Kết quả AI đề xuất:**

- Sử dụng một file CSS chung.
- Tổ chức hình ảnh trong thư mục riêng.
- Thống nhất tên file, CSS class và các thành phần giao diện.
- Sử dụng đường dẫn tương đối.

**Phản biện:** Không cần chia CSS thành quá nhiều file khi phạm vi giao diện còn nhỏ.

**Quyết định của nhóm:** Giữ cấu trúc thư mục đơn giản trong giai đoạn xây dựng Frontend ban đầu.

**Sinh viên kiểm tra và chỉnh sửa:** Rà soát cây thư mục, đường dẫn CSS, đường dẫn hình ảnh và quy ước đặt tên.

**Người kiểm tra:** Hồ Gia Bảo.

**Tài liệu đối chiếu:** Cấu trúc repository và các tệp HTML/CSS của Buổi 2.

---

## AI-005. Tham khảo thiết kế giao diện tổng thể

**Công cụ AI:** ChatGPT.

**Mục đích:** Hỗ trợ tổ chức bố cục giao diện và xây dựng hệ thống nhận diện thống nhất.

**Prompt chính (tóm tắt):** Đề xuất bố cục cho bốn trang HTML theo phong cách ấm cúng của cửa hàng làm bánh, bao gồm bảng màu, kiểu chữ, thành phần dùng chung và nguyên tắc điều hướng.

**Kết quả AI đề xuất:**

- Trang chủ có banner và sản phẩm nổi bật.
- Trang danh sách sản phẩm sử dụng bố cục lưới.
- Trang chi tiết sản phẩm tập trung thông tin, hình ảnh và quy cách đóng gói.
- Trang giới thiệu làm rõ giá trị khác biệt của BakeMate.
- Sử dụng tông màu nâu, kem và vàng.
- Tham khảo font Be Vietnam Pro.
- Đề xuất vùng nội dung tối đa 1200px.

**Phản biện:** Các thành phần giao diện phải phù hợp với yêu cầu nghiệp vụ và không tạo liên kết đến chức năng chưa được triển khai.

**Quyết định của nhóm:** Thống nhất định hướng thiết kế và hệ thống nhận diện dùng chung.

**Sinh viên kiểm tra và chỉnh sửa:** Lựa chọn màu sắc, kiểu chữ, bố cục và trực tiếp điều chỉnh thiết kế theo định hướng thương hiệu.

**Người kiểm tra:** Vũ Ngọc Minh Thư.

**Tài liệu đối chiếu:** `docs/ui-design.md` và tài liệu thiết kế giao diện.

---

## AI-006. Tham khảo xây dựng Header và Hero Banner

**Công cụ AI:** ChatGPT.

**Mục đích:** Tham khảo cách triển khai phần đầu trang và banner trang chủ bằng HTML5/CSS3.

**Prompt chính (tóm tắt):** Đề xuất những phần HTML/CSS cần bổ sung cho logo, thanh điều hướng, ô tìm kiếm, biểu tượng giỏ hàng, ảnh banner và nút CTA; sử dụng Semantic HTML, Flexbox và Media Query.

**Kết quả AI đề xuất:**

- Sử dụng các thành phần HTML có ngữ nghĩa.
- Tổ chức header bằng Flexbox.
- Bổ sung trạng thái hover và focus.
- Điều chỉnh giao diện trên màn hình nhỏ.
- Tham khảo cách bố trí ảnh nền và CTA.

**Phản biện:** Ô tìm kiếm và biểu tượng giỏ hàng ở giai đoạn này mới thể hiện giao diện, chưa đồng nghĩa đã có đầy đủ chức năng xử lý.

**Quyết định của nhóm:** Triển khai header và banner theo bộ quy chuẩn giao diện đã thống nhất.

**Sinh viên kiểm tra và chỉnh sửa:** Điều chỉnh bố cục, hình ảnh, liên kết và CSS theo cấu trúc website thực tế.

**Người kiểm tra:** Phạm Hoài Thương.

**Tài liệu đối chiếu:** `index.html`, `css/style.css` và hình ảnh giao diện.

---

## AI-007. Xây dựng giao diện danh sách sản phẩm

**Công cụ AI:** ChatGPT.

**Mục đích:** Tham khảo cách tổ chức các thẻ sản phẩm và bố cục lưới.

**Prompt chính (tóm tắt):** Sử dụng dữ liệu sản phẩm do nhóm cung cấp để tham khảo bố cục danh sách có ảnh, tên, giá, nút xem chi tiết và khả năng responsive.

**Kết quả AI đề xuất:**

- Sử dụng CSS Grid cho danh sách sản phẩm.
- Thống nhất kích thước hình ảnh và nội dung thẻ.
- Điều chỉnh số cột theo kích thước màn hình.

**Phản biện:** Đề xuất ban đầu bố trí toàn bộ danh sách sản phẩm trong `index.html`, chưa phù hợp với cấu trúc website.

**Quyết định của nhóm:** Chuyển danh sách sản phẩm sang `products.html`; trang chủ giữ sản phẩm nổi bật và nút điều hướng.

**Sinh viên kiểm tra và chỉnh sửa:** Điều chỉnh vị trí danh sách, dữ liệu sản phẩm, đường dẫn xem chi tiết và bố cục thẻ sản phẩm.

**Người kiểm tra:** Trần Lê Như Hậu, Nguyễn Thị Hoài Thương.

**Tài liệu đối chiếu:** `index.html`, `products.html` và `css/style.css`.

---

## AI-008. Xây dựng giao diện chi tiết sản phẩm

**Công cụ AI:** Gemini.

**Mục đích:** Tham khảo bố cục trang chi tiết sản phẩm và khối liên kết công thức làm bánh.

**Prompt chính (tóm tắt):** Đề xuất bố cục trang chi tiết có breadcrumb, hình ảnh, thông tin sản phẩm, giá bán, quy cách đóng gói, số lượng và công thức liên quan.

**Kết quả AI đề xuất:**

- Bố cục hai cột trên Desktop.
- Khu vực ảnh chính và ảnh phụ.
- Thông tin giá và quy cách đóng gói.
- Khối công thức có sử dụng sản phẩm.
- Khối sản phẩm mua kèm.
- Chuyển sang bố cục một cột trên màn hình nhỏ.

**Phản biện:** Cần kiểm tra sự thống nhất giữa sản phẩm trong prompt và sản phẩm được hiển thị, tránh nhầm lẫn tên, hình ảnh, giá và quy cách.

**Quyết định của nhóm:** Giữ bố cục hai cột và khối liên kết công thức; xây dựng một trang chi tiết mẫu trong phạm vi Buổi 2.

**Sinh viên kiểm tra và chỉnh sửa:** Rà soát dữ liệu sản phẩm, điều chỉnh bố cục và kiểm tra khả năng hiển thị.

**Người kiểm tra:** Siu Đen Ny, Hồ Gia Bảo.

**Tài liệu đối chiếu:** `product-detail.html`, `css/style.css` và hình ảnh giao diện.

---

## AI-009. Xây dựng trang giới thiệu BakeMate

**Công cụ AI:** ChatGPT.

**Mục đích:** Tham khảo cách tổ chức nội dung giới thiệu thương hiệu và giá trị khác biệt của BakeMate.

**Prompt chính (tóm tắt):** Đề xuất bố cục trang giới thiệu dựa trên mô hình kinh doanh, nhóm khách hàng mục tiêu và định hướng mua nguyên liệu theo công thức.

**Kết quả AI đề xuất:**

- Giới thiệu tổng quan BakeMate.
- Trình bày câu chuyện và giá trị thương hiệu.
- Làm rõ mô hình mua hàng theo công thức.
- Tham khảo bố cục xen kẽ hình ảnh và văn bản.
- Bổ sung CTA và khu vực thông tin liên hệ.

**Phản biện:** Không sử dụng thông tin địa chỉ, số điện thoại hoặc thông tin kinh doanh do AI tự tạo mà chưa được xác minh.

**Quyết định của nhóm:** Sử dụng nội dung phù hợp với định hướng dự án và hệ thống nhận diện đã thống nhất.

**Sinh viên kiểm tra và chỉnh sửa:** Điều chỉnh câu chữ, hình ảnh, thông tin giới thiệu và liên kết điều hướng.

**Người kiểm tra:** Trần Lê Như Hậu, Dương Thuý Hiền.

**Tài liệu đối chiếu:** `about.html` và tài liệu giới thiệu dự án.

---

## AI-010. Rà soát khả năng Responsive

**Công cụ AI:** ChatGPT.

**Mục đích:** Tham khảo phương án khắc phục các vấn đề hiển thị trên Desktop, Tablet và Mobile.

**Prompt chính (tóm tắt):** Phân tích ảnh kiểm tra và CSS tại các kích thước màn hình 1366px, 768px và 390px; đề xuất điều chỉnh thanh tìm kiếm, menu, lưới sản phẩm và banner.

**Kết quả AI đề xuất:**

- Thay chiều rộng cố định của thanh tìm kiếm bằng Flexbox.
- Tham khảo cách điều chỉnh menu và số cột sản phẩm.
- Rà soát các Media Query trùng lặp.
- Kiểm tra nguy cơ lặp chữ trên ảnh banner.

**Phản biện:** Không phải mọi đề xuất đều cần áp dụng. Bố cục hai cột sản phẩm trên Mobile vẫn phù hợp với giao diện hiện tại.

**Quyết định của nhóm:**

- Áp dụng điều chỉnh Flexbox cho thanh tìm kiếm trên màn hình tối đa 480px.
- Giữ bố cục sản phẩm hai cột.
- Ghi nhận việc rà soát Media Query trùng lặp để tiếp tục xử lý.
- Kiểm tra thêm ảnh banner trước khi thay đổi.

**Sinh viên kiểm tra và chỉnh sửa:** Đối chiếu kết quả hiển thị bằng Chrome DevTools và hình ảnh trước, sau điều chỉnh.

**Người kiểm tra:** Siu Đen Ny.

**Tài liệu đối chiếu:** CSS responsive và ảnh kiểm tra giao diện tại ba kích thước màn hình.

---

## AI-011. Tham khảo hiệu ứng Hover và Focus

**Công cụ AI:** Gemini.

**Mục đích:** Cải thiện phản hồi trực quan khi người dùng tương tác với các thành phần giao diện.

**Prompt chính (tóm tắt):** Đề xuất trạng thái `:hover`, `:focus-visible` và `:active` cho menu, nút CTA, thẻ sản phẩm và ô nhập liệu.

**Kết quả AI đề xuất:**

- Sử dụng transition và thay đổi màu sắc.
- Tham khảo hiệu ứng đổ bóng và transform.
- Bổ sung focus-visible cho thao tác bàn phím.
- Hạn chế thay đổi kích thước gây xô lệch bố cục.

**Phản biện:** Một số hiệu ứng có thể gây dịch chuyển giao diện nếu áp dụng thay đổi width, height hoặc margin.

**Quyết định của nhóm:** Ưu tiên các hiệu ứng màu sắc, đổ bóng và chuyển động vừa phải.

**Sinh viên kiểm tra và chỉnh sửa:** Điều chỉnh CSS, kiểm tra hiệu ứng và tính nhất quán giữa các trang.

**Người kiểm tra:** Hồ Gia Bảo.

**Tài liệu đối chiếu:** `css/style.css` và hình ảnh trạng thái tương tác.

---

## AI-012. Xây dựng danh sách kiểm tra Frontend

**Công cụ AI:** ChatGPT.

**Mục đích:** Tham khảo checklist kiểm tra giao diện sau khi tích hợp các trang HTML.

**Prompt chính (tóm tắt):** Đề xuất tiêu chí kiểm tra liên kết, hình ảnh, CSS dùng chung, số lượng sản phẩm, responsive và trạng thái tương tác.

**Kết quả AI đề xuất:**

- Kiểm tra thuộc tính `href` và `src`.
- Kiểm tra đường dẫn CSS.
- Rà soát dữ liệu và số lượng sản phẩm.
- Kiểm tra khả năng hiển thị đa thiết bị.
- Kiểm tra tính nhất quán của giao diện.

**Phản biện:** Nhận xét từ AI không thay thế việc mở website và kiểm tra trực tiếp trên trình duyệt.

**Quyết định của nhóm:** Sử dụng checklist làm cơ sở rà soát và ghi nhận các vấn đề cần hoàn thiện.

**Sinh viên kiểm tra và chỉnh sửa:** Kiểm tra liên kết, hình ảnh và bố cục; đối chiếu các nhận xét khác nhau về hình ảnh sản phẩm trước khi kết luận.

**Người kiểm tra:** Trần Thị Bảo Ngọc.

**Tài liệu đối chiếu:** Các tệp HTML, CSS và kết quả kiểm tra Frontend.

---

## AI-013. Rà soát chất lượng mã nguồn Frontend

**Công cụ AI:** ChatGPT.

**Mục đích:** Tham khảo phương pháp đánh giá chất lượng HTML/CSS và nhận diện lỗi trong bản dựng giao diện.

**Prompt chính (tóm tắt):** Rà soát Semantic HTML, CSS class, CSS Grid, Flexbox, Media Query, đường dẫn liên kết, hình ảnh và mức độ phù hợp với wireframe.

**Kết quả AI đề xuất:**

- Rà soát các fragment URL liên kết đến trang chi tiết sản phẩm.
- Kiểm tra các ID đích tương ứng.
- Nhận diện những thành phần giao diện chưa có JavaScript.
- Kiểm tra selector và Media Query dư thừa.

**Phản biện:** Không xem việc chưa có Backend, giỏ hàng động hoặc thanh toán là lỗi bắt buộc của giai đoạn xây dựng giao diện tĩnh.

**Quyết định của nhóm:** Ghi nhận những fragment thiếu ID đích để điều chỉnh trong giai đoạn hoàn thiện; giữ phạm vi một trang chi tiết sản phẩm mẫu.

**Sinh viên kiểm tra và chỉnh sửa:** Đối chiếu đường dẫn, ID, cấu trúc HTML và kết quả hiển thị thực tế.

**Người kiểm tra:** Vũ Ngọc Minh Thư.

**Tài liệu đối chiếu:** Mã nguồn Frontend và bảng kiểm thử Buổi 2.

---

## AI-014. Hỗ trợ tổ chức nội dung README.md

**Công cụ AI:** ChatGPT.

**Mục đích:** Tham khảo cấu trúc tài liệu giới thiệu repository và hướng dẫn sử dụng website.

**Prompt chính (tóm tắt):** Đề xuất README gồm giới thiệu dự án, cấu trúc thư mục, công nghệ, danh sách trang, cách mở website, cách kiểm tra responsive và các giới hạn của phiên bản hiện tại.

**Nội dung yêu cầu hỗ trợ:**

- Giới thiệu dự án BakeMate.
- Trình bày cấu trúc mã nguồn.
- Hướng dẫn mở và kiểm tra website.
- Mô tả các chức năng.
- Ghi nhận những nội dung chưa được triển khai.

**Phản biện:** README phải phản ánh đúng trạng thái thực tế của dự án, không ghi nhận các chức năng động hoặc thay đổi CSS chưa hoàn thành.

**Quyết định của nhóm:** Sử dụng README để mô tả phạm vi phiên bản giao diện và cập nhật theo tiến độ phát triển.

**Sinh viên kiểm tra và chỉnh sửa:** Rà soát tên tệp, công nghệ sử dụng, hướng dẫn chạy và các giới hạn của phiên bản.

**Người kiểm tra:** Phạm Hoài Thương.

**Người đối chiếu thông tin:** Trần Thị Bảo Ngọc.

**Tài liệu đối chiếu:** `README.md` và cấu trúc repository.

**Trạng thái:** Tài liệu hiện có ghi nhận yêu cầu gửi AI, nhưng chưa lưu đầy đủ phản hồi AI riêng biệt. Kết quả cần được đối chiếu với README thực tế.

---

# 6. GIAI ĐOẠN 3 – PHÁT TRIỂN CHỨC NĂNG JAVASCRIPT

## AI-015. Mở rộng danh mục sản phẩm, giỏ hàng và Blog

### Công cụ AI

Google Antigravity (Antigravity Agent sử dụng Gemini).

### Mục đích sử dụng

Hỗ trợ rà soát và hoàn thiện một số chức năng JavaScript sau giai đoạn xây dựng giao diện tĩnh, bao gồm danh mục sản phẩm, giỏ hàng và nội dung Blog.

### Prompt chính (tóm tắt)

Nhóm yêu cầu giữ nguyên kiến trúc Vanilla JavaScript và CSS hiện có, không chuyển sang Bootstrap 5.

Nội dung yêu cầu bao gồm:

- Mở rộng danh mục lên 21 sản phẩm.
- Chuẩn hóa ba nhóm danh mục sản phẩm.
- Bổ sung hình ảnh sản phẩm.
- Rà soát khóa lưu trữ `bakemate_cart`.
- Bổ sung thuộc tính `recipeGroupId`.
- Hoàn thiện trang Blog.
- Bổ sung mã giảm giá `CHAOBANMOI`.
- Rà soát luồng đặt hàng COD.
- Cập nhật tài liệu kiểm thử.

### Kết quả hỗ trợ được ghi nhận

Theo nhật ký Buổi 3, Antigravity hỗ trợ đề xuất và thực hiện các thay đổi liên quan đến:

- Cập nhật dữ liệu 21 sản phẩm trong `js/products.js`.
- Chuẩn hóa ba nhóm danh mục: Nguyên liệu, Dụng cụ, Phụ kiện và Đóng gói.
- Tổ chức bộ 63 hình ảnh sản phẩm.
- Cập nhật `js/storage.js`.
- Cập nhật `js/search-filter.js`.
- Cập nhật `js/product-detail.js`.
- Cập nhật `js/cart.js`.
- Bổ sung cơ chế phân nhóm sản phẩm theo `recipeGroupId`.
- Xử lý áp dụng và hủy mã giảm giá.
- Bổ sung `blog.html` và `js/blog.js`.
- Hỗ trợ liên kết công thức với giỏ hàng.

### Ghi nhận về hình ảnh sản phẩm

Bộ hình ảnh sản phẩm trong giai đoạn này bao gồm ảnh sản phẩm thực tế, một số hình ảnh do AI tạo và hình ảnh minh họa được kết xuất bằng công cụ đồ họa cục bộ.

Những hình ảnh này được sử dụng làm tài nguyên hiển thị sản phẩm trong website mô phỏng, không được xem là ảnh chụp minh chứng kiểm thử hoặc bằng chứng về hàng hóa thực tế.

### Phản biện và kiểm chứng

- Không chuyển sang Bootstrap 5 vì có thể gây xung đột với hệ thống CSS hiện có.
- Kiểm tra sự thống nhất giữa dữ liệu sản phẩm và hình ảnh.
- Rà soát logic lưu trữ giỏ hàng.
- Kiểm tra cách nhóm sản phẩm theo công thức.
- Kiểm tra điều kiện áp dụng mã giảm giá.
- Đối chiếu các chức năng với phạm vi yêu cầu Buổi 3.

### Quyết định của nhóm

Giữ kiến trúc Vanilla JavaScript và CSS hiện có, lựa chọn các thay đổi phù hợp với cấu trúc dự án.

Những thay đổi do Antigravity hỗ trợ cần được rà soát, điều chỉnh và kiểm thử trước khi ghi nhận là chức năng hoàn thành.

### Nội dung sinh viên kiểm tra và chỉnh sửa

- Rà soát cấu trúc mã nguồn được thay đổi.
- Kiểm tra dữ liệu và đường dẫn ảnh sản phẩm.
- Kiểm tra các điều kiện xử lý giỏ hàng.
- Đối chiếu chức năng Blog và Recipe-to-Cart.
- Kiểm tra khả năng hiển thị trên các thiết bị.
- Rà soát tài liệu kiểm thử trước khi cập nhật.

### Người kiểm tra

- Hồ Gia Bảo.
- Trần Thị Bảo Ngọc.
- Phạm Hoài Thương.

### Tài liệu đối chiếu

- `js/products.js`
- `js/storage.js`
- `js/search-filter.js`
- `js/product-detail.js`
- `js/cart.js`
- `js/blog.js`
- `blog.html`
- `docs/test-report.md`
- Thư mục hình ảnh sản phẩm.

---

# 7. GIAI ĐOẠN 4 – PHÁT TRIỂN FULL-STACK VÀ HOÀN THIỆN HỆ THỐNG

Các nội dung dưới đây được tổng hợp theo nhiệm vụ cuối kỳ và Phụ lục H của báo cáo BakeMate.

Khác với các bản ghi AI-001 đến AI-015, đây là bản tổng hợp phạm vi hỗ trợ theo nhóm công việc, không phải bản ghi nguyên văn từng phiên hội thoại AI. Thành viên phụ trách cần đối chiếu với lịch sử sử dụng và minh chứng tương ứng.

## 7.1. Phân tích nghiệp vụ và hoàn thiện yêu cầu hệ thống

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo cách hoàn thiện mô hình kinh doanh B2C.
- Hệ thống hóa các nhóm người dùng.
- Tham khảo quy trình mua sản phẩm riêng lẻ và mua theo công thức.
- Gợi ý các luồng nghiệp vụ và trường hợp ngoại lệ.
- Làm rõ chức năng quản trị.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu yêu cầu với chức năng website.
- Rà soát Use Case và quy trình nghiệp vụ.
- Điều chỉnh phạm vi quyền hạn của Customer, Super Admin, Admin và Staff.
- Kiểm tra tính phù hợp của các yêu cầu với hệ thống thực tế.

**Tài liệu đối chiếu:** Chương 2, sơ đồ Use Case và tài liệu yêu cầu.

---

## 7.2. Thiết kế giao diện Desktop và Mobile trên Figma

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo phương án tổ chức bố cục.
- Gợi ý phân cấp thông tin.
- Tham khảo cách bố trí thành phần giao diện.
- Đề xuất tiêu chí đánh giá UI/UX.
- Tham khảo nguyên tắc thiết kế responsive.

**Nội dung sinh viên phụ trách kiểm tra:**

- Trực tiếp xây dựng và chỉnh sửa thiết kế trên Figma.
- Lựa chọn màu sắc, kiểu chữ và thành phần giao diện.
- Rà soát luồng thao tác trên Desktop và Mobile.
- Đối chiếu thiết kế với website đã hiện thực hóa.
- Điều chỉnh các thành phần chưa nhất quán.

**Tài liệu đối chiếu:** Figma, Chương 3 và hình ảnh giao diện.

---

## 7.3. Tổ chức kiến trúc MVC và Backend

**Công cụ khai báo:** ChatGPT, Gemini, Google Antigravity.

**Phạm vi hỗ trợ:**

- Tham khảo phương pháp tổ chức kiến trúc MVC.
- Giải thích vai trò của Model, View và Controller.
- Tham khảo cơ chế định tuyến và xử lý yêu cầu.
- Google Antigravity hỗ trợ tra cứu cấu trúc thư mục và rà soát một số đoạn mã liên quan.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu kiến trúc với cấu trúc repository.
- Kiểm tra mối liên hệ giữa các thành phần MVC.
- Rà soát logic tiếp nhận và xử lý yêu cầu.
- Điều chỉnh mã nguồn theo quy ước của dự án.
- Kiểm tra sự phối hợp giữa Frontend và Backend.

**Thành viên liên quan:**

- Hồ Gia Bảo.
- Nguyễn Thị Hoài Thương.
- Dương Thuý Hiền.

**Tài liệu đối chiếu:** Mục 4.1, mục 4.2 và mã nguồn PHP.

---

## 7.4. Thiết kế cơ sở dữ liệu và sơ đồ ERD

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo phương pháp xác định thực thể và thuộc tính.
- Giải thích khóa chính và khóa ngoại.
- Tham khảo quan hệ giữa các bảng dữ liệu.
- Gợi ý phương pháp trình bày sơ đồ ERD.

**Nội dung sinh viên phụ trách kiểm tra:**

- Rà soát thực thể và thuộc tính.
- Đối chiếu sơ đồ ERD với cấu trúc SQL.
- Kiểm tra mối quan hệ giữa sản phẩm, công thức và nguyên liệu.
- Kiểm tra dữ liệu giỏ hàng, khách hàng và đơn hàng.
- Điều chỉnh các nội dung mô tả chưa phù hợp.

**Thành viên liên quan:**

- Trần Lê Như Hậu.
- Trần Thị Bảo Ngọc.
- Nguyễn Thị Hoài Thương.
- Dương Thuý Hiền.

**Tài liệu đối chiếu:** Sơ đồ ERD, tệp SQL và mục 4.2.

---

## 7.5. Hoàn thiện chức năng Recipe-to-Cart

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo logic quy đổi định lượng.
- Tham khảo phương pháp lựa chọn quy cách đóng gói.
- Gợi ý các trường hợp ngoại lệ.
- Giải thích logic liên kết nguyên liệu với sản phẩm.

**Nội dung sinh viên phụ trách kiểm tra:**

- Kiểm tra định lượng nguyên liệu tiêu chuẩn.
- Rà soát công thức tính theo khẩu phần.
- Kiểm tra đơn vị đo và quy cách đóng gói.
- Kiểm tra số lượng sản phẩm cần mua.
- Rà soát cơ chế bỏ chọn nguyên liệu hoặc dụng cụ.
- Đối chiếu tổng chi phí và dữ liệu giỏ hàng.

**Thành viên liên quan:** Hồ Gia Bảo, Trần Lê Như Hậu.

**Tài liệu đối chiếu:** Mã nguồn Recipe-to-Cart, dữ liệu sản phẩm và công thức.

---

## 7.6. Tích hợp chức năng thanh toán

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo tài liệu kỹ thuật của các phương thức thanh toán.
- Tìm hiểu cơ chế VietQR và VNPay Sandbox.
- Tham khảo quy trình tiếp nhận phản hồi giao dịch.
- Gợi ý cách xử lý trường hợp giao dịch không thành công.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu tài liệu nhà cung cấp.
- Rà soát giá trị đơn hàng và trạng thái thanh toán.
- Kiểm tra điều kiện xử lý giao dịch.
- Phân biệt kiểm thử mô phỏng và giao dịch thực tế.

**Thành viên liên quan:** Hồ Gia Bảo.

**Tài liệu đối chiếu:** Mã nguồn thanh toán, tài liệu tích hợp API và mục 4.7.

**Giới hạn:** Việc có mã nguồn tích hợp hoặc giao diện thanh toán không đồng nghĩa giao dịch qua nhà cung cấp đã được xác nhận thành công.

---

## 7.7. Tích hợp xác thực tài khoản và dịch vụ bảo mật

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo Google OAuth 2.0.
- Tìm hiểu PHPMailer và SMTP.
- Tham khảo cơ chế xác thực OTP.
- Nghiên cứu Cloudflare Turnstile.
- Gợi ý cách xử lý lỗi xác thực.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu thông tin kỹ thuật với tài liệu chính thức.
- Rà soát điều kiện xác thực.
- Kiểm tra quy trình gửi OTP.
- Kiểm tra phản hồi xác thực.
- Phân biệt các dịch vụ đã xác minh hoạt động và chưa hoàn tất.

**Thành viên liên quan:** Nguyễn Thị Hoài Thương.

**Tài liệu đối chiếu:** Mã nguồn xác thực, tài liệu API và minh chứng kiểm tra trên Hosting.

---

## 7.8. Nghiên cứu API vận chuyển và chatbot

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo GHN Express API.
- Tìm hiểu cơ chế tiếp nhận và xử lý yêu cầu.
- Tham khảo phương thức điều phối chatbot.
- Gợi ý cách xử lý khi dịch vụ bên ngoài không khả dụng.
- Tham khảo phương án tra cứu dữ liệu nội bộ.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu thông tin theo tài liệu kỹ thuật.
- Rà soát dữ liệu gửi và nhận.
- Kiểm tra trạng thái tích hợp.
- Phân biệt phản hồi tra cứu nội bộ và phản hồi từ API AI bên ngoài.

**Thành viên liên quan:** Dương Thuý Hiền.

**Tài liệu đối chiếu:** Mục 4.7, mã nguồn dịch vụ và tài liệu kiểm thử.

---

## 7.9. Triển khai website trên Hosting

**Công cụ khai báo:** ChatGPT, Gemini, Google Antigravity.

**Phạm vi hỗ trợ:**

- Tham khảo quy trình cấu hình Hosting.
- Tìm hiểu cách kết nối cơ sở dữ liệu MariaDB.
- Tham khảo cách quản lý biến môi trường.
- Google Antigravity hỗ trợ rà soát mã nguồn và nhận diện một số vấn đề kỹ thuật.

**Nội dung sinh viên phụ trách kiểm tra:**

- Kiểm tra cấu hình môi trường.
- Rà soát đường dẫn và quyền truy cập.
- Kiểm tra kết nối cơ sở dữ liệu.
- Đối chiếu kết quả vận hành trên website.
- Rà soát các lỗi phát sinh trong quá trình triển khai.

**Thành viên liên quan:**

- Hồ Gia Bảo.
- Dương Thuý Hiền.

**Tài liệu đối chiếu:**

- Mục 4.6.
- Pull Request #156.
- Hồ sơ minh chứng triển khai alwaysdata.
- Kết quả kiểm tra Hosting ngày 09/12/2026.

---

## 7.10. Kiểm thử website

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo cách xây dựng Test Case.
- Gợi ý dữ liệu đầu vào và kết quả mong đợi.
- Nhận diện các trường hợp ngoại lệ.
- Tham khảo cách tổ chức báo cáo kiểm thử.

**Nội dung sinh viên phụ trách kiểm tra:**

- Xác định điều kiện kiểm thử.
- Rà soát kịch bản kiểm thử.
- Thực hiện thao tác trên website.
- Đối chiếu kết quả thực tế với kết quả mong đợi.
- Ghi nhận lỗi và các vấn đề cần hoàn thiện.

**Thành viên liên quan:** Phạm Hoài Thương và các thành viên phụ trách chức năng tương ứng.

**Tài liệu đối chiếu:** Mục 4.8, bảng Test Case, Issues và hình ảnh minh chứng.

---

## 7.11. Khảo sát và đánh giá trải nghiệm người dùng

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo cách xây dựng câu hỏi khảo sát.
- Gợi ý phân nhóm nội dung phản hồi.
- Tham khảo tiêu chí đánh giá trải nghiệm.
- Hỗ trợ tổ chức nội dung đề xuất cải tiến.

**Nội dung sinh viên phụ trách kiểm tra:**

- Rà soát câu hỏi theo mục tiêu khảo sát.
- Kiểm tra tính phù hợp của biểu mẫu.
- Tổng hợp dữ liệu phản hồi thực tế.
- Đối chiếu nhận định với dữ liệu thu thập được.
- Xác định các vấn đề cần cải tiến.

**Thành viên liên quan:**

- Trần Lê Như Hậu.
- Trần Thị Bảo Ngọc.

**Tài liệu đối chiếu:** Mục 4.9, biểu mẫu khảo sát và dữ liệu phản hồi.

**Giới hạn:** AI không được sử dụng để tạo người tham gia khảo sát, phản hồi hoặc dữ liệu khảo sát giả.

---

## 7.12. Hoàn thiện báo cáo và tài liệu dự án

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo phương án tổ chức nội dung.
- Rà soát thuật ngữ chuyên ngành.
- Hỗ trợ biên tập văn phong.
- Tham khảo cách trình bày kết quả.
- Gợi ý cấu trúc hướng dẫn sử dụng và nhật ký AI.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu báo cáo với kết quả thực hiện.
- Kiểm tra sự nhất quán giữa các chương.
- Rà soát hình ảnh và bảng biểu.
- Kiểm tra nguồn tài liệu tham khảo.
- Điều chỉnh các nhận định chưa có căn cứ.
- Rà soát phạm vi đóng góp của từng thành viên.

**Thành viên liên quan:** Toàn bộ thành viên Nhóm 03.

**Tài liệu đối chiếu:** Báo cáo cuối kỳ, README và Phụ lục H.

---

# 8. TỔNG HỢP PHẠM VI SỬ DỤNG AI THEO THÀNH VIÊN

Phần này tổng hợp 62 mục nhiệm vụ tương ứng với nội dung khai báo trong Phụ lục H của báo cáo.

Mỗi dòng thể hiện một nhiệm vụ chuyên môn, không mặc nhiên đại diện cho một lần sử dụng AI riêng biệt.

## 8.1. Siu Đen Ny

**Công cụ:** ChatGPT, Gemini.

| Mã | Mục báo cáo hoặc nhiệm vụ | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|
| H01 | 2.1. Tổng quan hệ thống | Tham khảo mô hình B2C và quy trình nghiệp vụ. | Điều chỉnh mô hình, đối tượng sử dụng và quyền hạn. |
| H02 | 3.2.2. Thiết kế Mobile | Gợi ý bố cục và luồng thao tác. | Thiết kế, chỉnh sửa Figma và rà soát điều hướng. |
| H03 | 4.1.2. Các công nghệ sử dụng | Giải thích vai trò của các công nghệ. | Đối chiếu với công nghệ và mã nguồn thực tế. |
| H04 | 4.5. Tích hợp website | Tham khảo tiêu chí rà soát giao diện. | Kiểm tra liên kết và hiển thị đa thiết bị. |
| H05 | 4.7. Tích hợp API | Tham khảo vai trò, giới hạn và rủi ro API. | Đối chiếu tài liệu kỹ thuật và trạng thái tích hợp. |
| H06 | Phụ lục H | Gợi ý cấu trúc khai báo AI. | Tổng hợp nội dung theo nhiệm vụ từng thành viên. |

---

## 8.2. Phạm Hoài Thương

**Công cụ:** ChatGPT, Gemini.

| Mã | Mục báo cáo hoặc nhiệm vụ | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|
| H07 | 1.4. Phương pháp thực hiện | Tham khảo cách tổ chức phương pháp nghiên cứu. | Điều chỉnh theo quy trình thực hiện của nhóm. |
| H08 | 1.5. Phạm vi nghiên cứu | Gợi ý cách xác định giới hạn đề tài. | Đối chiếu phạm vi với chức năng thực tế. |
| H09 | 3.1. Lựa chọn layout | Tham khảo tiêu chí lựa chọn bố cục. | Đánh giá và lựa chọn phương án phù hợp. |
| H10 | 3.2.1. Thiết kế Desktop | Gợi ý bố cục giao diện. | Rà soát thiết kế trên Figma. |
| H11 | Đặc tả giao diện quản trị | Hệ thống hóa nhóm chức năng quản trị. | Kiểm tra chức năng và phạm vi quyền hạn. |
| H12 | 4.7. Tích hợp API | Giải thích quy trình kết nối và bảo mật. | Đối chiếu tài liệu và minh chứng tích hợp. |
| H13 | 4.8. Kiểm thử website | Gợi ý Test Case và trường hợp ngoại lệ. | Rà soát thao tác và kết quả kiểm thử. |
| H14 | 5.1. Kết quả đạt được | Tham khảo cách tổ chức nội dung tổng kết. | Đối chiếu với kết quả thực hiện. |
| H15 | Demo và tài liệu tham khảo | Hỗ trợ biên tập kịch bản và trích dẫn. | Kiểm tra chức năng demo và tài liệu gốc. |

---

## 8.3. Hồ Gia Bảo

**Công cụ:** ChatGPT, Gemini, Google Antigravity.

| Mã | Mục báo cáo hoặc nhiệm vụ | Công cụ AI | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|---|
| H16 | 4.1.1. Cấu trúc thư mục | ChatGPT, Gemini | Tham khảo cách tổ chức mã nguồn. | Đối chiếu cấu trúc repository. |
| H17 | 4.3. Xây dựng giao diện | ChatGPT, Gemini, Antigravity | Tham khảo mã nguồn và rà soát lỗi hiển thị. | Kiểm tra, điều chỉnh mã và giao diện. |
| H18 | 4.4. Chức năng JavaScript | ChatGPT, Gemini, Antigravity | Tham khảo thuật toán, giải thích mã, hỗ trợ phát triển chức năng và xác định lỗi. | Rà soát logic, điều chỉnh mã nguồn và chạy thử. |
| H19 | 4.5. Tích hợp website | ChatGPT, Gemini, Antigravity | Tham khảo xử lý lỗi tích hợp và tra cứu mã liên quan. | Kiểm tra kết nối Frontend–Backend. |
| H20 | 4.6. Hosting | ChatGPT, Gemini | Tham khảo cấu hình và xử lý lỗi môi trường. | Kiểm tra cấu hình và vận hành website. |
| H21 | Tích hợp thanh toán | ChatGPT, Gemini | Tham khảo VietQR và VNPay Sandbox. | Rà soát logic giao dịch và trạng thái thanh toán. |
| H22 | Hướng dẫn cài đặt | ChatGPT, Gemini | Gợi ý cấu trúc tài liệu hướng dẫn. | Kiểm tra thông tin cấu hình và cách vận hành. |

---

## 8.4. Trần Lê Như Hậu

**Công cụ:** ChatGPT, Gemini.

| Mã | Mục báo cáo hoặc nhiệm vụ | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|
| H23 | 2.3. Phân tích yêu cầu | Tham khảo Use Case và luồng nghiệp vụ. | Điều chỉnh tác nhân, điều kiện và luồng xử lý. |
| H24 | 2.4. Mô tả chức năng | Hệ thống hóa các chức năng website. | Rà soát chức năng và quy tắc nghiệp vụ. |
| H25 | 3.2.2. Thiết kế Mobile | Gợi ý bố cục màn hình nhỏ. | Chỉnh sửa thiết kế và luồng điều hướng. |
| H26 | 4.2.2. Sơ đồ ERD | Giải thích thực thể và mối quan hệ. | Kiểm tra sơ đồ và cấu trúc dữ liệu. |
| H27 | 4.2.3. Cấu trúc bảng dữ liệu | Tham khảo thuộc tính và khóa dữ liệu. | Đối chiếu với tệp SQL. |
| H28 | 4.4. Chức năng JavaScript | Tham khảo logic Recipe-to-Cart. | Kiểm tra định lượng và quy cách đóng gói. |
| H29 | 4.9. Khảo sát | Gợi ý câu hỏi và tiêu chí đánh giá. | Rà soát biểu mẫu và phản hồi thực tế. |
| H30 | 5.2. Hạn chế | Tham khảo tiêu chí xác định hạn chế. | Đối chiếu với trạng thái hệ thống. |
| H31 | 5.3. Hướng phát triển | Tham khảo phương án cải tiến. | Lựa chọn định hướng phù hợp. |

---

## 8.5. Nguyễn Thị Hoài Thương

**Công cụ:** ChatGPT, Gemini, Google Antigravity.

| Mã | Mục báo cáo hoặc nhiệm vụ | Công cụ AI | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|---|
| H32 | 1.2. Mục tiêu nghiên cứu | ChatGPT, Gemini | Hỗ trợ diễn đạt mục tiêu. | Điều chỉnh theo phạm vi dự án. |
| H33 | 1.3. Đối tượng nghiên cứu | ChatGPT, Gemini | Gợi ý cách phân loại đối tượng. | Rà soát các nhóm người dùng và nghiệp vụ. |
| H34 | 3.1. Lựa chọn layout | ChatGPT, Gemini | Tham khảo cách tổ chức bố cục. | Đánh giá phương án thiết kế. |
| H35 | 3.2.1. Thiết kế Desktop | ChatGPT, Gemini | Gợi ý thành phần giao diện. | Rà soát, chỉnh sửa Figma. |
| H36 | 4.2.1. Tổng quan cơ sở dữ liệu | ChatGPT, Gemini | Giải thích phương thức lưu trữ dữ liệu. | Đối chiếu với MariaDB. |
| H37 | 4.2.4. Cấu trúc Backend | ChatGPT, Gemini, Antigravity | Giải thích MVC và hỗ trợ tra cứu mã nguồn. | Kiểm tra cấu trúc Model, View, Controller và Routes. |
| H38 | 4.2.5. Nghiệp vụ phía máy chủ | ChatGPT, Gemini, Antigravity | Tham khảo logic xử lý và rà soát mã PHP. | Kiểm tra dữ liệu đầu vào và điều kiện nghiệp vụ. |
| H39 | 4.4. Chức năng JavaScript | ChatGPT, Gemini | Tham khảo xử lý tương tác. | Rà soát điều kiện xử lý và phản hồi. |
| H40 | API và xác thực tài khoản | ChatGPT, Gemini | Tham khảo OTP, OAuth, SMTP và Turnstile. | Kiểm tra tài liệu và trạng thái xác thực. |
| H41 | Lời cảm ơn và lời mở đầu | ChatGPT, Gemini | Hỗ trợ biên tập câu chữ. | Chỉnh sửa theo nội dung thực tế của đồ án. |

---

## 8.6. Dương Thuý Hiền

**Công cụ:** ChatGPT, Gemini, Google Antigravity.

| Mã | Mục báo cáo hoặc nhiệm vụ | Công cụ AI | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|---|
| H42 | 2.2. Phân tích website tương tự | ChatGPT, Gemini | Gợi ý tiêu chí phân tích và so sánh. | Đối chiếu với website tham khảo. |
| H43 | 4.1.1. Cấu trúc thư mục | ChatGPT, Gemini, Antigravity | Giải thích và hỗ trợ tra cứu mã nguồn. | Kiểm tra cấu trúc repository. |
| H44 | 4.2.1. Tổng quan cơ sở dữ liệu | ChatGPT, Gemini | Tham khảo kiến thức lưu trữ dữ liệu. | Đối chiếu với cấu trúc MariaDB. |
| H45 | 4.2.4. Cấu trúc Backend | ChatGPT, Gemini | Tham khảo kiến trúc MVC. | Kiểm tra thành phần Backend. |
| H46 | 4.2.5. Nghiệp vụ phía máy chủ | ChatGPT, Gemini | Giải thích quy trình xử lý yêu cầu. | Rà soát logic và dữ liệu nghiệp vụ. |
| H47 | 4.6. Triển khai Hosting | ChatGPT, Gemini, Antigravity | Tham khảo cấu hình và nhận diện lỗi kỹ thuật. | Kiểm tra cấu hình và kết nối cơ sở dữ liệu. |
| H48 | API vận chuyển và chatbot | ChatGPT, Gemini | Tham khảo tài liệu API và phương thức xử lý. | Đối chiếu trạng thái hoạt động của dịch vụ. |
| H49 | Demo và tài liệu tham khảo | ChatGPT, Gemini | Hỗ trợ biên tập tài liệu. | Kiểm tra nội dung demo và nguồn tham khảo. |

---

## 8.7. Trần Thị Bảo Ngọc

**Công cụ:** ChatGPT, Gemini.

| Mã | Mục báo cáo hoặc nhiệm vụ | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|
| H50 | 1.1. Lý do chọn đề tài | Hệ thống hóa bối cảnh và vấn đề thực tiễn. | Kiểm tra nguồn và điều chỉnh lập luận. |
| H51 | 2.3. Phân tích yêu cầu | Tham khảo Use Case. | Rà soát các luồng nghiệp vụ. |
| H52 | 3.1. Lựa chọn layout | Gợi ý tiêu chí lựa chọn bố cục. | Đánh giá phương án thiết kế. |
| H53 | 3.2.1. Thiết kế Desktop | Tham khảo bố cục và phân cấp thông tin. | Chỉnh sửa giao diện trên Figma. |
| H54 | 4.2.2. Sơ đồ ERD | Giải thích thực thể và mối quan hệ. | Đối chiếu với cấu trúc dữ liệu. |
| H55 | 4.2.3. Cấu trúc bảng dữ liệu | Tham khảo cách trình bày thuộc tính. | Kiểm tra trường dữ liệu và khóa. |
| H56 | 4.3. Xây dựng giao diện | Hỗ trợ tổ chức nội dung mô tả. | Đối chiếu với giao diện thực tế. |
| H57 | 4.9. Khảo sát | Tham khảo câu hỏi và cách phân nhóm phản hồi. | Kiểm tra biểu mẫu và dữ liệu thực tế. |
| H58 | Quản lý Issues | Hỗ trợ diễn đạt nội dung mô tả lỗi. | Đối chiếu Issues với vấn đề được ghi nhận. |

---

## 8.8. Vũ Ngọc Minh Thư

**Công cụ:** ChatGPT, Gemini.

| Mã | Mục báo cáo hoặc nhiệm vụ | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|
| H59 | 2.2. Phân tích website tương tự | Gợi ý tiêu chí so sánh UI/UX. | Đối chiếu Beemart, Abby và Foodland. |
| H60 | 4.3. Xây dựng giao diện | Hỗ trợ diễn đạt chức năng và bố cục. | Kiểm tra nội dung với giao diện thực tế. |
| H61 | Đặc tả giao diện quản trị | Gợi ý cấu trúc chức năng quản trị. | Rà soát đặc tả và quyền hạn người dùng. |
| H62 | Rà soát giao diện | Tham khảo tiêu chí đánh giá UI/UX. | Kiểm tra hiển thị và tổng hợp góp ý. |

---

# 9. TỔNG HỢP PHẢN BIỆN VÀ QUYẾT ĐỊNH CỦA NHÓM

Nhóm không áp dụng nguyên trạng tất cả đề xuất từ AI. Các giải pháp được xem xét dựa trên yêu cầu nghiệp vụ, phạm vi học phần và kết quả kiểm tra thực tế.

| STT | Nội dung | Vấn đề hoặc đề xuất của AI | Quyết định của nhóm |
|---|---|---|---|
| 1 | Phạm vi dự án | Đề xuất nhiều chức năng nâng cao ngay từ đầu. | Ưu tiên chức năng cốt lõi và triển khai nâng cao theo tiến độ. |
| 2 | Recipe-to-Cart | Quy tắc định lượng và đóng gói chưa rõ ràng. | Làm rõ điều kiện quy đổi, lựa chọn sản phẩm và kiểm tra tồn kho. |
| 3 | Cấu trúc Frontend | Nguy cơ mở rộng quá phạm vi Buổi 2. | Tập trung bốn trang HTML và một file CSS dùng chung. |
| 4 | Danh sách sản phẩm | Đề xuất đặt toàn bộ danh sách tại trang chủ. | Chuyển sang products.html. |
| 5 | Chi tiết sản phẩm | Dữ liệu mẫu có nguy cơ không thống nhất. | Rà soát tên, ảnh, giá và quy cách đóng gói. |
| 6 | Responsive | Đề xuất chuyển lưới Mobile thành một cột. | Giữ hai cột vì bố cục hiện tại phù hợp. |
| 7 | Thanh tìm kiếm | Chiều rộng chưa phù hợp trên màn hình nhỏ. | Điều chỉnh bằng Flexbox. |
| 8 | Media Query | Phát hiện quy tắc CSS có thể trùng lặp. | Ghi nhận để tiếp tục rà soát; không kết luận đã sửa khi chưa có minh chứng. |
| 9 | Hover và Focus | Một số hiệu ứng có thể làm thay đổi bố cục. | Ưu tiên màu sắc, đổ bóng và transform. |
| 10 | Liên kết sản phẩm | Một số fragment URL có nguy cơ thiếu ID đích. | Ghi nhận và điều chỉnh theo phạm vi phát triển. |
| 11 | Công nghệ Frontend | Xem xét phương án chuyển sang Bootstrap 5. | Giữ Vanilla JavaScript và CSS hiện có. |
| 12 | Hình ảnh sản phẩm | Có sử dụng ảnh AI và hình minh họa kết xuất. | Khai báo rõ nguồn gốc, không sử dụng làm minh chứng giả. |
| 13 | README | Có nội dung chưa thống nhất với trạng thái triển khai. | Chỉ ghi nhận những thay đổi đã được xác minh. |
| 14 | API và thanh toán | Có nguy cơ đồng nhất mã nguồn tích hợp với kết quả hoạt động. | Phân biệt đã xây dựng, kiểm thử mô phỏng và xác minh thực tế. |
| 15 | Chatbot | Có thể nhầm phản hồi nội bộ với phản hồi từ API AI. | Phân biệt các chế độ xử lý và trạng thái kết nối. |

---

# 10. NGUYÊN TẮC KIỂM CHỨNG VÀ BẢO MẬT

## 10.1. Kiểm chứng thông tin nghiên cứu

Các khái niệm, số liệu thị trường, thông tin kỹ thuật và tài liệu tham khảo được AI đề xuất phải được đối chiếu với nguồn gốc phù hợp.

Không sử dụng các nguồn tài liệu chưa được xác minh hoặc tài liệu tham khảo không tồn tại.

## 10.2. Kiểm chứng mã nguồn

Mã nguồn có sử dụng AI hỗ trợ phải được thành viên phụ trách:

- Đọc và hiểu nguyên lý hoạt động.
- Rà soát cấu trúc và điều kiện xử lý.
- Điều chỉnh phù hợp với dự án.
- Kiểm tra sự tương thích với các chức năng liên quan.
- Kiểm thử trước khi tích hợp hoặc cập nhật.

## 10.3. Kiểm chứng giao diện

Các đề xuất thiết kế được đối chiếu với:

- Bản thiết kế Figma.
- Hệ thống nhận diện BakeMate.
- Yêu cầu nghiệp vụ.
- Giao diện thực tế trên trình duyệt.
- Kết quả kiểm tra responsive.

## 10.4. Kiểm chứng API và dịch vụ bên thứ ba

Nhóm phân biệt ba trạng thái:

| Trạng thái | Ý nghĩa |
|---|---|
| Đã xây dựng thành phần tích hợp | Mã nguồn hoặc giao diện hỗ trợ kết nối đã được phát triển. |
| Đã kiểm thử mô phỏng | Thành phần xử lý được kiểm tra bằng dữ liệu hoặc dịch vụ mô phỏng. |
| Đã xác minh hoạt động thực tế | Có minh chứng chức năng hoạt động với dịch vụ tương ứng trên môi trường triển khai. |

Theo báo cáo kiểm tra Hosting ngày 09/12/2026, chức năng gửi email OTP thông qua SMTP của alwaysdata và Cloudflare Turnstile đã được ghi nhận hoạt động trong các kịch bản kiểm tra.

Một số dịch vụ đăng nhập qua mạng xã hội, thanh toán trực tuyến và API AI bên ngoài vẫn cần tiếp tục xác minh. Chatbot đã được kiểm tra ở chế độ tra cứu dữ liệu nội bộ.

Các kết quả này không được mở rộng thành khẳng định toàn bộ dịch vụ đã hoạt động thành công.

## 10.5. Minh chứng đối chiếu

| Nhóm công việc | Minh chứng phù hợp |
|---|---|
| Phân tích nghiệp vụ | REQUIREMENTS.md, Use Case, báo cáo. |
| Thiết kế giao diện | Figma, wireframe và ảnh giao diện. |
| Phát triển mã nguồn | Tệp mã nguồn, Commit, Pull Request. |
| Quản lý lỗi | GitHub Issues và tài liệu rà soát lỗi. |
| Cơ sở dữ liệu | ERD, tệp SQL và cấu trúc bảng. |
| Kiểm thử | Test Case, kết quả chạy thử và ảnh minh chứng. |
| Triển khai | Hosting, nhật ký triển khai và tài liệu cấu hình đã loại bỏ thông tin nhạy cảm. |
| Hoàn thiện báo cáo | Báo cáo cuối kỳ, Phụ lục H và tài liệu tham khảo. |

Lịch sử Commit, Pull Request và Issues hỗ trợ đối chiếu quá trình phát triển nhưng không tự động chứng minh phạm vi sử dụng AI của từng thành viên.

## 10.6. Bảo mật thông tin

Nhóm không công khai trong nhật ký:

- Mật khẩu tài khoản.
- API Key hoặc Secret Key.
- Access Token.
- Thông tin xác thực Hosting.
- Thông tin đăng nhập cơ sở dữ liệu.
- Nội dung tệp .env chứa thông tin nhạy cảm.
- Dữ liệu cá nhân của khách hàng.
- Thông tin nhạy cảm trong lịch sử hội thoại AI.

## 10.7. Bổ sung bản ghi sử dụng AI

Khi có thêm phiên sử dụng AI cần ghi nhận, thành viên cập nhật nhật ký theo mẫu sau:

| Trường thông tin | Nội dung ghi nhận |
|---|---|
| Mã bản ghi | Mã định danh của lần sử dụng AI. |
| Ngày sử dụng | Ngày sử dụng thực tế, nếu còn lưu thông tin. |
| Thành viên | Người trực tiếp sử dụng hoặc người kiểm tra. |
| Công cụ | ChatGPT, Gemini hoặc Google Antigravity. |
| Nhiệm vụ | Chức năng hoặc mục báo cáo liên quan. |
| Mục đích | Vấn đề cần AI hỗ trợ. |
| Prompt | Yêu cầu nguyên văn hoặc bản tóm tắt. |
| Kết quả AI | Nội dung, phương án hoặc thay đổi được AI hỗ trợ. |
| Phản biện | Những vấn đề cần kiểm tra hoặc điều chỉnh. |
| Quyết định của nhóm | Nội dung áp dụng, chỉnh sửa hoặc loại bỏ. |
| Kiểm chứng | Công việc sinh viên trực tiếp kiểm tra. |
| Minh chứng | Commit, Pull Request, Issue hoặc tài liệu tương ứng. |

Không bổ sung ngày sử dụng, đường dẫn hội thoại, kết quả kiểm thử hoặc mã Commit giả khi không có thông tin xác minh.

---

# 11. CAM KẾT VỀ TÍNH TRUNG THỰC HỌC THUẬT

Nhóm 03 cam kết sử dụng ChatGPT, Gemini và Google Antigravity với mục đích hỗ trợ quá trình học tập, nghiên cứu và phát triển website BakeMate.

Việc sử dụng AI không thay thế trách nhiệm chuyên môn của các thành viên. Mỗi sinh viên có trách nhiệm hiểu, kiểm tra, giải thích và chỉnh sửa những nội dung hoặc mã nguồn thuộc phạm vi công việc được phân công.

Nhóm cam kết:

- Khai báo trung thực các công cụ AI đã sử dụng.
- Phân biệt nội dung AI hỗ trợ với đóng góp trực tiếp của sinh viên.
- Không sử dụng AI để che giấu mức độ đóng góp thực tế.
- Không tạo số liệu khảo sát hoặc phản hồi người dùng giả.
- Không tạo kết quả kiểm thử và hình ảnh minh chứng giả.
- Không tạo lịch sử Commit, Pull Request hoặc nhật ký sử dụng giả.
- Kiểm tra các nội dung và mã nguồn được AI hỗ trợ.
- Tôn trọng quyền sở hữu trí tuệ và quy định trích dẫn.
- Bảo mật thông tin cá nhân và thông tin kỹ thuật nhạy cảm.
- Chịu trách nhiệm đối với kết quả cuối cùng của đồ án.

Các thành viên có trách nhiệm rà soát phạm vi khai báo của mình và cập nhật khi phát hiện nội dung chưa phù hợp với quá trình thực hiện thực tế.

---

# 12. KẾT LUẬN

Trong quá trình phát triển dự án BakeMate, ChatGPT, Gemini và Google Antigravity được sử dụng nhằm hỗ trợ phân tích nghiệp vụ, tham khảo giải pháp kỹ thuật, thiết kế giao diện, phát triển mã nguồn, kiểm thử và hoàn thiện tài liệu.

Việc sử dụng AI giúp nhóm tiếp cận các phương án giải quyết vấn đề, nhận diện những nội dung cần điều chỉnh và hỗ trợ quá trình phát triển hệ thống. Tuy nhiên, các đề xuất của AI không được mặc nhiên xem là chính xác hoặc phù hợp với dự án.

Nhóm thực hiện lựa chọn, kiểm tra và điều chỉnh các nội dung dựa trên yêu cầu nghiệp vụ, tài liệu kỹ thuật, phạm vi học phần và trạng thái triển khai thực tế.

Nhật ký sử dụng AI được xây dựng nhằm đảm bảo tính minh bạch, hỗ trợ đối chiếu với Phụ lục H của báo cáo và làm rõ phạm vi trách nhiệm của từng thành viên trong quá trình thực hiện đồ án.

**AI là công cụ hỗ trợ. Nhóm chịu trách nhiệm đối với các quyết định chuyên môn, chất lượng mã nguồn, nội dung báo cáo và kết quả cuối cùng của dự án BakeMate.**

---

**Dự án:** BakeMate

**Thực hiện:** Nhóm 03 – Phát triển ứng dụng Thương mại điện tử

**Đơn vị:** Đại học Kinh tế Thành phố Hồ Chí Minh (UEH)

**Năm thực hiện:** 2026
