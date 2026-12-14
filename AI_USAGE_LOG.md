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

Trong quá trình thực hiện đồ án BakeMate – Nền tảng cung cấp nguyên liệu và dụng cụ làm bánh theo công thức, nhóm sử dụng các công cụ trí tuệ nhân tạo nhằm hỗ trợ nghiên cứu, phân tích yêu cầu nghiệp vụ, thiết kế giao diện, phát triển chức năng, rà soát mã nguồn, tìm hiểu dịch vụ tích hợp, kiểm thử và hoàn thiện báo cáo.

Phạm vi sử dụng AI gắn với quá trình phát triển website thương mại điện tử theo mô hình B2C, phục vụ các nhóm người dùng Guest, Customer, Super Admin, Admin và Staff. Nội dung hỗ trợ tập trung vào:

- Hệ thống hóa bối cảnh đề tài, mục tiêu, đối tượng và phạm vi nghiên cứu.
- Phân tích mô hình kinh doanh, yêu cầu chức năng, Use Case và quy trình nghiệp vụ.
- Tham khảo bố cục giao diện Desktop, Mobile và giao diện quản trị trên Figma.
- Giải thích công nghệ HTML5, CSS3, JavaScript, PHP, MariaDB và kiến trúc Model-View-Controller (MVC).
- Tham khảo cách tổ chức cơ sở dữ liệu, sơ đồ ERD, cấu trúc bảng và quan hệ giữa các thực thể.
- Hỗ trợ rà soát chức năng JavaScript, giỏ hàng và nghiệp vụ Smart Recipe-to-Cart.
- Tìm hiểu các dịch vụ tích hợp như thanh toán, vận chuyển, email, xác thực, chống bot và AI Chatbot.
- Gợi ý Test Case, tiêu chí đánh giá trải nghiệm, nội dung tổng kết và tài liệu hướng dẫn.

Trong đó, Smart Recipe-to-Cart là nghiệp vụ đặc trưng của BakeMate, hỗ trợ điều chỉnh khẩu phần, quy đổi định lượng, lựa chọn quy cách đóng gói và đưa nguyên liệu, dụng cụ cần thiết từ công thức vào giỏ hàng. AI Chatbot được xây dựng nhằm hỗ trợ tư vấn khách hàng thông qua dữ liệu nội bộ và các chế độ kết nối mô hình AI bên ngoài.

AI chỉ đóng vai trò hỗ trợ. Nhóm chịu trách nhiệm lựa chọn phương án, kiểm tra tính phù hợp, chỉnh sửa nội dung và mã nguồn, thực hiện kiểm thử cũng như quyết định phạm vi triển khai. Những đề xuất của AI không được mặc nhiên xem là kết quả đã hoàn thành hoặc bằng chứng cho thấy dịch vụ bên thứ ba đã hoạt động thành công.

Nhật ký này giữ cấu trúc theo bản gốc, đồng thời cập nhật nội dung theo báo cáo BakeMate phiên bản mới nhất và Bảng H.1 trong Phụ lục H. Các mục AI-001 đến AI-015 ghi nhận những hoạt động hỗ trợ trong các giai đoạn phát triển ban đầu; các mục tại Giai đoạn 4 tổng hợp phạm vi hỗ trợ theo nhiệm vụ cuối kỳ. Prompt được trình bày dưới dạng tóm tắt, không phải bản sao nguyên văn lịch sử hội thoại nếu chưa có dữ liệu gốc tương ứng.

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
| 1 | Siu Đen Ny | ChatGPT, Gemini | Tổng quan hệ thống, thiết kế Mobile, công nghệ sử dụng, tích hợp và hoàn thiện website, nghiên cứu API và tổng hợp Phụ lục H. |
| 2 | Phạm Hoài Thương | ChatGPT, Gemini | Phương pháp thực hiện, phạm vi nghiên cứu, lựa chọn layout, thiết kế Desktop, đặc tả giao diện quản trị, tích hợp API, kiểm thử và tổng kết kết quả. |
| 3 | Hồ Gia Bảo | ChatGPT, Gemini, Google Antigravity | Cấu trúc thư mục, giao diện website, chức năng JavaScript, tích hợp hệ thống, triển khai Hosting, thanh toán và hướng dẫn cài đặt, demo. |
| 4 | Trần Lê Như Hậu | ChatGPT, Gemini | Phân tích yêu cầu, mô tả chức năng, thiết kế Mobile, ERD, cấu trúc bảng dữ liệu, JavaScript, khảo sát, hạn chế và hướng phát triển. |
| 5 | Nguyễn Thị Hoài Thương | ChatGPT, Gemini, Google Antigravity | Mục tiêu, đối tượng nghiên cứu, layout, thiết kế Desktop, cơ sở dữ liệu, Backend, xử lý nghiệp vụ phía máy chủ, JavaScript và API xác thực. |
| 6 | Dương Thuý Hiền | ChatGPT, Gemini, Google Antigravity | Phân tích website tương tự, cấu trúc thư mục, cơ sở dữ liệu, Backend, xử lý nghiệp vụ phía máy chủ, Hosting, API vận chuyển và chatbot. |
| 7 | Trần Thị Bảo Ngọc | ChatGPT, Gemini | Lý do chọn đề tài, yêu cầu chức năng, layout, thiết kế Desktop, ERD, cấu trúc bảng dữ liệu, giao diện website, khảo sát và quản lý Issues. |
| 8 | Vũ Ngọc Minh Thư | ChatGPT, Gemini | Phân tích website tương tự, giao diện website, đặc tả giao diện quản trị và rà soát, phản hồi giao diện. |

Phạm vi công cụ trong bảng trên được cập nhật theo Bảng H.1 của báo cáo mới nhất. Google Antigravity được khai báo đối với Hồ Gia Bảo, Nguyễn Thị Hoài Thương và Dương Thuý Hiền; không mở rộng công cụ này sang các thành viên khác nếu Bảng H.1 không ghi nhận.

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

Hỗ trợ hệ thống hóa mô hình kinh doanh B2C, xác định nhóm người dùng, vấn đề cần giải quyết và các chức năng chính của website BakeMate.

### Prompt chính (tóm tắt)

Nhóm cung cấp thông tin về đề tài BakeMate, nhu cầu mua nguyên liệu và dụng cụ làm bánh, hành vi tìm kiếm công thức, các website thương mại điện tử tham khảo và định hướng phát triển chức năng mua nguyên liệu theo công thức. AI được yêu cầu hỗ trợ xác định mục tiêu, đối tượng, yêu cầu chức năng, quy trình nghiệp vụ và giới hạn triển khai.

### Kết quả AI đề xuất

- Hệ thống hóa mô hình B2C và hành trình mua sắm trực tuyến.
- Phân nhóm người dùng theo vai trò Guest, Customer, Super Admin, Admin và Staff.
- Xác định các nhóm chức năng sản phẩm, công thức, giỏ hàng, đặt hàng, quản trị và hỗ trợ khách hàng.
- Đề xuất làm rõ mối liên kết giữa công thức, nguyên liệu, dụng cụ và sản phẩm thương mại.
- Nhận diện Smart Recipe-to-Cart là chức năng tạo khác biệt cho BakeMate.
- Đề xuất xem xét AI Chatbot như một kênh hỗ trợ tư vấn nguyên liệu, dụng cụ và công thức.

### Phản biện và kiểm chứng

Các đề xuất ban đầu cần được làm rõ về phạm vi quyền hạn của từng vai trò, điều kiện đặt hàng, quy tắc quy đổi định lượng, tồn kho và quy cách đóng gói. Những chức năng có sử dụng dịch vụ bên ngoài cũng cần được phân biệt giữa mức nghiên cứu, xây dựng thành phần tích hợp và trạng thái đã xác minh hoạt động.

### Quyết định của nhóm

Nhóm lựa chọn mô hình B2C, tập trung vào các nghiệp vụ mua sắm và quản trị cửa hàng. Smart Recipe-to-Cart được xác định là chức năng đặc trưng, kết nối công thức với nguyên liệu, dụng cụ và giỏ hàng. AI Chatbot được đưa vào phạm vi hệ thống với các chế độ phản hồi khác nhau, nhưng mức độ hoạt động của từng dịch vụ AI bên ngoài phải được kiểm tra riêng.

### Nội dung sinh viên kiểm tra và chỉnh sửa

Đối chiếu mô hình kinh doanh với định hướng phát triển BakeMate; điều chỉnh quy trình nghiệp vụ và mô tả quyền hạn của Customer, Super Admin, Admin và Staff. Rà soát các chức năng theo phạm vi thực tế của website.

### Người kiểm tra

Siu Đen Ny.

### Tài liệu đối chiếu

- Mục 2.1. Tổng quan về hệ thống BakeMate.
- Sơ đồ Use Case và quy trình nghiệp vụ.
- Danh sách yêu cầu chức năng trong báo cáo.

---

## AI-002. Phản biện yêu cầu dự án

### Công cụ AI

Gemini.

### Mục đích sử dụng

Phản biện các yêu cầu chức năng, kiểm tra tính đầy đủ của tác nhân, luồng nghiệp vụ, điều kiện thực hiện và những trường hợp ngoại lệ trong hệ thống.

### Prompt chính (tóm tắt)

Nhóm cung cấp mô tả mô hình BakeMate, danh sách chức năng dự kiến, nhóm người dùng và các luồng nghiệp vụ chính. Gemini được yêu cầu rà soát tác nhân, Use Case, điều kiện trước và sau khi thực hiện, luồng thay thế, trường hợp ngoại lệ và các yêu cầu có nguy cơ vượt quá phạm vi triển khai.

### Kết quả AI đề xuất

- Làm rõ quyền truy cập và chức năng tương ứng với từng vai trò.
- Rà soát luồng tìm kiếm, xem sản phẩm, xem công thức, thêm sản phẩm vào giỏ và đặt hàng.
- Bổ sung các trường hợp dữ liệu đầu vào không hợp lệ hoặc sản phẩm không còn đủ tồn kho.
- Làm rõ nghiệp vụ quản lý đơn hàng, tồn kho, sản phẩm, công thức và nội dung.
- Xác định các luồng thay thế khi người dùng chưa đăng nhập hoặc dịch vụ tích hợp không khả dụng.
- Kiểm tra sự nhất quán giữa đặc tả chức năng và hành vi thực tế của website.

### Phản biện và kiểm chứng

Không phải mọi đề xuất mở rộng đều cần triển khai trong phạm vi đồ án. Các luồng nghiệp vụ phải phù hợp với chức năng đã xây dựng, phân quyền thực tế và dữ liệu của hệ thống. Đặc biệt, không được mô tả một dịch vụ API hoặc chức năng quản trị là hoàn thiện nếu chưa có mã nguồn và kết quả kiểm tra tương ứng.

### Quyết định của nhóm

Nhóm điều chỉnh Use Case và đặc tả chức năng theo các vai trò thực tế của BakeMate. Những chức năng chưa hoàn thiện hoặc chưa có đủ minh chứng được ghi nhận là giới hạn, không trình bày như kết quả đã nghiệm thu.

### Nội dung sinh viên kiểm tra và chỉnh sửa

Rà soát, điều chỉnh tác nhân, điều kiện thực hiện, luồng chính, luồng thay thế và ngoại lệ theo yêu cầu nghiệp vụ, đối tượng sử dụng và hành vi thực tế của hệ thống.

### Người kiểm tra

Trần Thị Bảo Ngọc và Trần Lê Như Hậu.

### Tài liệu đối chiếu

- Mục 2.3. Phân tích yêu cầu chức năng.
- Mục 2.4. Mô tả chức năng website.
- Sơ đồ Use Case và đặc tả nghiệp vụ.

---

# 5. GIAI ĐOẠN 2 – THIẾT KẾ VÀ PHÁT TRIỂN GIAO DIỆN

Các bản ghi trong giai đoạn này mô tả quá trình tham khảo và hoàn thiện giao diện ban đầu. Những trang HTML, CSS và thành phần giao diện được nhắc đến trong các lần sử dụng AI là tư liệu của giai đoạn phát triển trước; không được hiểu là cấu trúc triển khai cuối cùng của website. Ở phiên bản báo cáo mới, giao diện được tổ chức theo các nhóm người dùng Guest/Customer, Admin và Staff, thiết kế trên Figma cho Desktop và Mobile, sau đó được hiện thực hóa trong hệ thống PHP theo kiến trúc MVC.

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

## AI-015. Hoàn thiện tương tác sản phẩm, giỏ hàng và Smart Recipe-to-Cart

### Công cụ AI

ChatGPT, Gemini và Google Antigravity.

### Mục đích sử dụng

Hỗ trợ giải thích, rà soát và hoàn thiện các tương tác phía giao diện liên quan đến danh mục sản phẩm, tìm kiếm, lọc, giỏ hàng, nội dung công thức và nghiệp vụ Smart Recipe-to-Cart. Google Antigravity được sử dụng bổ trợ trong việc đọc mã nguồn và gợi ý vị trí có thể phát sinh lỗi theo nhiệm vụ kỹ thuật được khai báo.

### Prompt chính (tóm tắt)

Nhóm yêu cầu AI xem xét mã nguồn và logic tương tác hiện có, tập trung vào việc kiểm tra dữ liệu đầu vào, điều kiện xử lý, kết quả cập nhật trên giao diện và sự phối hợp với Backend. Nội dung hỗ trợ bao gồm tìm kiếm, lọc sản phẩm, cập nhật giỏ hàng, nhóm sản phẩm theo công thức, thay đổi khẩu phần và hiển thị kết quả tính toán. Yêu cầu không tự ý thay đổi kiến trúc hoặc bổ sung nghiệp vụ ngoài phạm vi đã thống nhất.

### Kết quả hỗ trợ được ghi nhận

- Tham khảo cách tổ chức logic tìm kiếm và lọc sản phẩm.
- Hỗ trợ giải thích các thao tác cập nhật số lượng, thêm và xóa sản phẩm trong giỏ hàng.
- Tham khảo cách liên kết sản phẩm trong cùng một combo công thức thông qua `recipe_group_id`.
- Hỗ trợ rà soát quá trình điều chỉnh khẩu phần và tính lại định lượng nguyên liệu.
- Tham khảo cách kiểm tra quy cách đóng gói, số lượng cần mua và dữ liệu tồn kho.
- Hỗ trợ xem xét việc đánh dấu nguyên liệu người dùng đã có thông qua chức năng tủ nguyên liệu.
- Gợi ý hướng kiểm tra lỗi tương tác và cập nhật giao diện sau khi nhận phản hồi từ máy chủ.

### Phản biện và kiểm chứng

- Kết quả tính toán phải được đối chiếu với định lượng gốc, số khẩu phần, đơn vị đo và quy cách đóng gói.
- Không mặc nhiên chấp nhận kết quả AI nếu chưa kiểm tra số lượng sản phẩm, lượng dư, giá bán và tồn kho.
- Các sản phẩm được thêm từ cùng công thức phải được phân nhóm đúng, không ảnh hưởng đến sản phẩm mua riêng lẻ.
- Cần kiểm tra dữ liệu đầu vào không hợp lệ và các trường hợp sản phẩm hết hàng.
- Google Antigravity chỉ hỗ trợ đọc mã và gợi ý vị trí lỗi; thành viên phụ trách vẫn phải hiểu, chỉnh sửa và chạy thử mã nguồn.

### Quyết định của nhóm

Nhóm giữ nguyên kiến trúc và quy tắc nghiệp vụ đã thống nhất, sử dụng các đề xuất phù hợp để rà soát chức năng. Smart Recipe-to-Cart được kiểm tra theo các bước điều chỉnh khẩu phần, quy đổi định lượng, lựa chọn quy cách đóng gói và thêm sản phẩm theo nhóm công thức.

### Nội dung sinh viên kiểm tra và chỉnh sửa

- Kiểm tra logic tìm kiếm, lọc và cập nhật sản phẩm.
- Rà soát công thức tính định lượng theo khẩu phần.
- Kiểm tra đơn vị đo, quy cách đóng gói, số lượng cần mua và tồn kho.
- Đối chiếu dữ liệu giỏ hàng và mã nhóm công thức.
- Chạy thử các chức năng và kiểm tra phản hồi trên giao diện.
- Rà soát thay đổi mã nguồn trước khi tích hợp.

### Người kiểm tra

- Hồ Gia Bảo.
- Trần Lê Như Hậu.
- Nguyễn Thị Hoài Thương.

### Tài liệu đối chiếu

- Mục 4.4. Xây dựng chức năng bằng JavaScript.
- Mã nguồn RecipeController, RecipeModel và các thành phần tính toán liên quan.
- Dữ liệu công thức, nguyên liệu, biến thể sản phẩm và giỏ hàng.
- Kết quả kiểm thử Smart Recipe-to-Cart.

---

# 7. GIAI ĐOẠN 4 – PHÁT TRIỂN FULL-STACK VÀ HOÀN THIỆN HỆ THỐNG

Các nội dung dưới đây được tổng hợp theo nhiệm vụ trong Bảng H.1 của báo cáo BakeMate mới nhất. Đây là bản tổng hợp phạm vi hỗ trợ theo nhiệm vụ, không phải bản xuất nguyên văn từng phiên hội thoại AI. Những kết quả kiểm thử, trạng thái API và minh chứng được mô tả theo báo cáo; không suy rộng từ kết quả mô phỏng sang hoạt động thực tế trên Hosting.

## 7.1. Phân tích nghiệp vụ và hoàn thiện yêu cầu hệ thống

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Hệ thống hóa mô hình kinh doanh B2C và quy trình hoạt động của BakeMate.
- Phân loại các nhóm người dùng Guest, Customer, Super Admin, Admin và Staff.
- Tham khảo cách xác định tác nhân, Use Case, luồng chính, luồng thay thế và ngoại lệ.
- Hỗ trợ mô tả chức năng khách hàng, quản trị và nghiệp vụ Recipe-to-Cart.
- Rà soát mối liên hệ giữa yêu cầu chức năng và quy trình nghiệp vụ.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu mô hình kinh doanh với định hướng phát triển BakeMate.
- Rà soát quyền hạn và chức năng của từng vai trò.
- Chỉnh sửa Use Case theo yêu cầu nghiệp vụ và hành vi thực tế.
- Kiểm tra điều kiện thực hiện, dữ liệu đầu vào và kết quả của từng chức năng.
- Loại bỏ những yêu cầu chưa thuộc phạm vi triển khai.

**Thành viên liên quan:**

- Siu Đen Ny.
- Trần Lê Như Hậu.
- Trần Thị Bảo Ngọc.

**Tài liệu đối chiếu:** Mục 2.1, 2.3 và 2.4; sơ đồ Use Case và đặc tả chức năng.

---

## 7.2. Thiết kế giao diện Desktop và Mobile trên Figma

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo tiêu chí lựa chọn layout và phân chia khu vực hiển thị.
- Gợi ý cách phân cấp thông tin và tổ chức thành phần giao diện.
- Tham khảo bố cục Desktop và Mobile.
- Hỗ trợ rà soát luồng mua sắm, điều hướng và tính nhất quán giữa các màn hình.
- Gợi ý cấu trúc Dashboard và các nhóm chức năng dành cho Super Admin, Admin và Staff.

**Nội dung sinh viên phụ trách kiểm tra:**

- Trực tiếp thiết kế và chỉnh sửa giao diện trên Figma.
- Đánh giá bố cục theo yêu cầu chức năng, đặc điểm khách hàng và nhận diện BakeMate.
- Kiểm tra tính nhất quán giữa các màn hình Desktop và Mobile.
- Rà soát đặc tả giao diện quản trị theo quyền hạn thực tế của từng vai trò.
- Đối chiếu bản thiết kế với giao diện website sau khi hiện thực hóa.

**Thành viên liên quan:**

- Siu Đen Ny.
- Phạm Hoài Thương.
- Trần Lê Như Hậu.
- Nguyễn Thị Hoài Thương.
- Trần Thị Bảo Ngọc.
- Vũ Ngọc Minh Thư.

**Tài liệu đối chiếu:** Mục 3.1, 3.2.1, 3.2.2; file Figma và ảnh giao diện.

---

## 7.3. Tổ chức kiến trúc MVC và Backend

**Công cụ khai báo:** ChatGPT, Gemini; Google Antigravity hỗ trợ một số nhiệm vụ rà soát mã nguồn của Nguyễn Thị Hoài Thương.

**Phạm vi hỗ trợ:**

- Tham khảo phương pháp tổ chức kiến trúc Model-View-Controller (MVC).
- Giải thích vai trò của Model, View, Controller và Routes.
- Hỗ trợ diễn giải luồng tiếp nhận yêu cầu, xử lý dữ liệu và trả kết quả.
- Tham khảo cách kết nối Backend với MariaDB.
- Google Antigravity hỗ trợ tra cứu thành phần mã nguồn và rà soát một số đoạn xử lý PHP theo nhiệm vụ được khai báo.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu cấu trúc MVC với repository và mã nguồn PHP.
- Kiểm tra mối liên hệ giữa Controller, Model, View và các thành phần xử lý.
- Rà soát dữ liệu đầu vào, điều kiện nghiệp vụ và phản hồi từ máy chủ.
- Kiểm tra sự phối hợp giữa Frontend, Backend và cơ sở dữ liệu.
- Chỉnh sửa mô tả theo kiến trúc thực tế, không áp dụng nguyên trạng cấu trúc mẫu do AI đề xuất.

**Thành viên liên quan:**

- Nguyễn Thị Hoài Thương.
- Dương Thuý Hiền.

**Tài liệu đối chiếu:** Mục 4.1.1, 4.2.4, 4.2.5 và mã nguồn PHP.

---

## 7.4. Thiết kế cơ sở dữ liệu và sơ đồ ERD

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Hệ thống hóa vai trò của cơ sở dữ liệu trong website thương mại điện tử.
- Tham khảo cách xác định thực thể, thuộc tính và mối quan hệ.
- Giải thích khóa chính, khóa ngoại và cấu trúc các bảng.
- Gợi ý cách trình bày sơ đồ ERD.
- Hỗ trợ diễn giải nhóm dữ liệu sản phẩm, biến thể, công thức, nguyên liệu, giỏ hàng, đơn hàng và tài khoản.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu mô tả với hệ quản trị MariaDB.
- Kiểm tra sơ đồ ERD với cấu trúc dữ liệu thực tế.
- Kiểm tra tên trường, kiểu dữ liệu, khóa và quan hệ dựa trên tệp SQL.
- Rà soát sự nhất quán giữa dữ liệu công thức, nguyên liệu, sản phẩm và giỏ hàng.
- Điều chỉnh những mô tả chưa phù hợp với cấu trúc cơ sở dữ liệu.

**Thành viên liên quan:**

- Nguyễn Thị Hoài Thương.
- Dương Thuý Hiền.
- Trần Lê Như Hậu.
- Trần Thị Bảo Ngọc.

**Tài liệu đối chiếu:** Mục 4.2.1, 4.2.2, 4.2.3; sơ đồ ERD, tệp SQL và cấu trúc MariaDB.

---

## 7.5. Hoàn thiện chức năng Recipe-to-Cart

**Công cụ khai báo:** ChatGPT, Gemini; Google Antigravity hỗ trợ rà soát mã nguồn trong nhiệm vụ JavaScript của Hồ Gia Bảo.

**Phạm vi hỗ trợ:**

- Tham khảo logic điều chỉnh khẩu phần và quy đổi định lượng nguyên liệu.
- Giải thích cách lựa chọn quy cách đóng gói.
- Tham khảo cách kiểm tra tồn kho và số lượng sản phẩm cần mua.
- Hỗ trợ diễn giải chức năng tủ nguyên liệu (Pantry Memory).
- Tham khảo cách nhóm các sản phẩm được thêm từ cùng công thức vào giỏ hàng.

**Nội dung sinh viên phụ trách kiểm tra:**

- Kiểm tra công thức quy đổi khẩu phần trong khoảng giá trị được hệ thống cho phép.
- Rà soát đơn vị đo và định lượng nguyên liệu.
- Đối chiếu kết quả lựa chọn quy cách đóng gói với dữ liệu biến thể và tồn kho.
- Kiểm tra nguyên liệu người dùng đánh dấu đã có được loại trừ phù hợp.
- Kiểm tra mã nhóm `recipe_group_id` khi thêm combo vào giỏ hàng.
- Đối chiếu tổng chi phí và dữ liệu giỏ hàng với kết quả tính toán.

**Thành viên liên quan:**

- Hồ Gia Bảo.
- Trần Lê Như Hậu.
- Nguyễn Thị Hoài Thương.

**Tài liệu đối chiếu:** Mục 4.4, RecipeController, RecipeModel, RecipeEntity, IngredientPackagingCalculator, ToolPackagingCalculator và dữ liệu cơ sở dữ liệu.

**Giới hạn cần ghi nhận:** Hệ thống ưu tiên quy cách đóng gói được quản trị viên cấu hình thông qua các thuộc tính liên quan. Báo cáo nêu rằng hệ thống chưa tự động chuyển sang một quy cách khác cùng đơn vị đo khi quy cách đã chỉ định không đáp ứng; đây là hướng có thể tiếp tục mở rộng.

---

## 7.6. Tích hợp chức năng thanh toán

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo tài liệu kỹ thuật của VietQR và VNPay Sandbox.
- Tìm hiểu cách khởi tạo thông tin thanh toán và tiếp nhận phản hồi giao dịch.
- Tham khảo phương thức đối soát giao dịch qua Casso và SePay.
- Gợi ý cách xử lý trạng thái giao dịch, lỗi xác thực và trường hợp dịch vụ không khả dụng.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu tài liệu nhà cung cấp với mã nguồn.
- Kiểm tra giá trị đơn hàng và điều kiện xử lý giao dịch.
- Rà soát phản hồi, trạng thái đơn hàng và dữ liệu thanh toán.
- Phân biệt giao diện hiển thị/demo, adapter kiểm thử mô phỏng và giao dịch thực tế.
- Không kết luận thanh toán trực tuyến thành công nếu chưa có minh chứng giao dịch tương ứng.

**Thành viên liên quan:** Hồ Gia Bảo.

**Tài liệu đối chiếu:** Mục 4.7, mã nguồn thanh toán, tài liệu VietQR, VNPay Sandbox, Casso và SePay.

**Giới hạn:** Báo cáo ghi nhận luồng COD đã được kiểm tra trên Hosting. VietQR ở trạng thái hiển thị/demo; VNPay, Casso và SePay chủ yếu được kiểm tra qua adapter mô phỏng, chưa có bằng chứng giao dịch thật trên Hosting.

---

## 7.7. Tích hợp xác thực tài khoản và dịch vụ bảo mật

**Công cụ khai báo:** ChatGPT, Gemini, Google Antigravity.

**Phạm vi hỗ trợ:**

- Tìm hiểu Provinces Open API.
- Tham khảo Google OAuth 2.0.
- Hỗ trợ nghiên cứu PHPMailer và SMTP.
- Tham khảo cơ chế gửi và xác minh OTP.
- Tìm hiểu Cloudflare Turnstile.
- Google Antigravity hỗ trợ tra cứu và rà soát một số thành phần mã nguồn liên quan đến Backend.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu tài liệu kỹ thuật của từng nhà cung cấp.
- Kiểm tra điều kiện xác thực và dữ liệu phản hồi.
- Rà soát quy trình đăng ký, đăng nhập và quên mật khẩu.
- Kiểm tra cơ chế gửi OTP và xác minh chống bot.
- Phân biệt kết quả kiểm thử adapter với hoạt động đầu cuối trên Hosting.

**Thành viên liên quan:** Nguyễn Thị Hoài Thương.

**Tài liệu đối chiếu:** Mục 4.2.5 và 4.7; mã nguồn xác thực, tài liệu nhà cung cấp và bảng kết quả kiểm thử.

**Giới hạn:** Báo cáo ghi nhận adapter OTP 4/4 PASS, adapter Google OAuth 11/11 PASS và adapter Turnstile 8/8 PASS trong môi trường kiểm thử tương ứng. Các kết quả này không tự động chứng minh email thật đã được gửi ổn định, đăng nhập Google đã hoạt động trên Hosting hoặc Turnstile đã được cấu hình đầy đủ trên môi trường triển khai.

---

## 7.8. Nghiên cứu API vận chuyển và chatbot

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo tài liệu GHN Express API.
- Tìm hiểu phương thức tính phí, tạo vận đơn và theo dõi giao hàng.
- Hỗ trợ diễn giải lớp xử lý vận chuyển nội bộ.
- Tham khảo cách điều phối chatbot giữa dữ liệu nội bộ, Hugging Face và Google Gemini.
- Gợi ý xử lý lỗi, giới hạn sử dụng và trường hợp dịch vụ bên ngoài không khả dụng.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu nội dung với tài liệu API và mã nguồn.
- Kiểm tra dữ liệu gửi, dữ liệu nhận và trạng thái tích hợp.
- Phân biệt lớp ShippingService nội bộ với kết nối trực tiếp GHN Express API.
- Kiểm tra phản hồi `local_catalog` và phân biệt với phản hồi từ mô hình AI bên ngoài.
- Không kết luận Gemini hoặc Hugging Face đã phản hồi thành công trên Hosting nếu chưa có minh chứng.

**Thành viên liên quan:** Dương Thuý Hiền.

**Tài liệu đối chiếu:** Mục 4.7, mã nguồn dịch vụ vận chuyển, ChatbotService và bảng tổng hợp trạng thái API.

**Giới hạn:** Báo cáo ghi nhận hệ thống đang sử dụng lớp ShippingService nội bộ và chưa xác nhận kết nối trực tiếp GHN Express API để tạo vận đơn. Chatbot đã có phản hồi từ dữ liệu nội bộ trên Hosting; cuộc gọi thực tế đến Gemini API và Hugging Face chưa được xác minh.

---

## 7.9. Triển khai website trên Hosting

**Công cụ khai báo:** ChatGPT, Gemini, Google Antigravity.

**Phạm vi hỗ trợ:**

- Tham khảo cấu hình Hosting và kết nối MariaDB.
- Tìm hiểu cách quản lý biến môi trường.
- Hỗ trợ rà soát đường dẫn, quyền truy cập và cấu hình triển khai.
- Google Antigravity hỗ trợ nhận diện nguyên nhân của một số lỗi kỹ thuật trong quá trình triển khai.

**Nội dung sinh viên phụ trách kiểm tra:**

- Kiểm tra thông tin cấu hình và đường dẫn.
- Rà soát kết nối cơ sở dữ liệu.
- Kiểm tra khả năng truy cập website trên Hosting.
- Đối chiếu chức năng thực tế với trạng thái ghi nhận trong báo cáo.
- Bảo vệ API Key, Secret Key, mật khẩu và thông tin xác thực.

**Thành viên liên quan:**

- Hồ Gia Bảo.
- Dương Thuý Hiền.

**Tài liệu đối chiếu:**

- Mục 4.6.
- Pull Request #156.
- Hồ sơ minh chứng triển khai alwaysdata.
- Kết quả kiểm tra Hosting ngày 08–09/12/2026.

---

## 7.10. Kiểm thử website

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo cách xây dựng Test Case.
- Gợi ý dữ liệu đầu vào, kết quả mong đợi và trường hợp ngoại lệ.
- Hỗ trợ phân nhóm kiểm thử theo Customer, Staff, Admin và các chức năng đặc trưng.
- Tham khảo cách trình bày kết quả kiểm thử theo môi trường.

**Nội dung sinh viên phụ trách kiểm tra:**

- Xác định điều kiện và môi trường kiểm thử.
- Thực hiện thao tác trên website.
- Đối chiếu kết quả thực tế với kết quả mong đợi.
- Ghi nhận đúng trạng thái PASS, FAIL, CHƯA ĐẠT hoặc CHƯA RÕ.
- Không cộng kết quả QA cô lập vào kết quả kiểm thử Hosting.
- Không đánh dấu PASS chỉ dựa trên ảnh chụp giao diện.

**Thành viên liên quan:** Phạm Hoài Thương và các thành viên phụ trách chức năng tương ứng.

**Tài liệu đối chiếu:** Mục 4.8, bảng Test Case, Issues và ảnh minh chứng.

**Kết quả cần lưu ý:** Báo cáo ghi nhận 9 trường hợp kiểm thử phía khách hàng trên Hosting; C01–C06 và C08 đạt, C07 chưa đạt do thiếu cấu hình Secret Key Turnstile, C09 chưa rõ về hiển thị giao diện bản đồ. Ở nhóm Staff/Admin, các trường hợp S01–S04 và A01–A03 có kết quả đạt; A04 ghi nhận lỗi giao diện bộ lọc ngày trên Dashboard Admin. Những kết quả này phải được giữ đúng theo môi trường và phạm vi thao tác đã kiểm tra.

---

## 7.11. Khảo sát và đánh giá trải nghiệm người dùng

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo cách xây dựng câu hỏi khảo sát.
- Gợi ý cách phân nhóm phản hồi.
- Hỗ trợ tổ chức tiêu chí đánh giá giao diện, khả năng điều hướng và trải nghiệm mua sắm.
- Tham khảo cách xác định các vấn đề cần cải tiến.

**Nội dung sinh viên phụ trách kiểm tra:**

- Điều chỉnh biểu mẫu theo mục tiêu nghiên cứu.
- Kiểm tra dữ liệu phản hồi thu thập được.
- Đối chiếu nhận định và đề xuất cải tiến với dữ liệu thực tế.
- Phân biệt người đã trực tiếp truy cập website với người chỉ đánh giá dựa trên hình ảnh giao diện.
- Không sử dụng AI để tạo người tham gia hoặc dữ liệu khảo sát giả.

**Thành viên liên quan:**

- Trần Lê Như Hậu.
- Trần Thị Bảo Ngọc.

**Tài liệu đối chiếu:** Mục 4.9, biểu mẫu khảo sát và dữ liệu phản hồi.

**Giới hạn:** Báo cáo ghi nhận 54 người tham gia; trong đó 22 người từng truy cập website, còn 32 người đánh giá dựa trên hình ảnh giao diện. Vì vậy, kết quả phản ánh cảm nhận trong phạm vi mẫu khảo sát, không thay thế kiểm thử chức năng và không đại diện cho toàn bộ khách hàng mục tiêu.

---

## 7.12. Hoàn thiện báo cáo và tài liệu dự án

**Công cụ khai báo:** ChatGPT, Gemini.

**Phạm vi hỗ trợ:**

- Tham khảo cách tổ chức nội dung báo cáo.
- Rà soát thuật ngữ chuyên ngành và sự thống nhất giữa các chương.
- Hỗ trợ biên tập lời cảm ơn, lời mở đầu và nội dung tổng kết.
- Hỗ trợ biên tập kịch bản demo và tài liệu tham khảo.
- Gợi ý cấu trúc hướng dẫn cài đặt, vận hành và trình bày minh chứng.

**Nội dung sinh viên phụ trách kiểm tra:**

- Đối chiếu báo cáo với chức năng và trạng thái triển khai thực tế.
- Kiểm tra số liệu, hình ảnh, bảng biểu và nguồn tài liệu.
- Rà soát các nhận định về API, Hosting, kiểm thử và khảo sát.
- Kiểm tra kịch bản demo theo chức năng thực tế.
- Đối chiếu hướng dẫn cài đặt với môi trường dự án.
- Xác nhận phạm vi sử dụng AI của từng thành viên.

**Thành viên liên quan:**

- Siu Đen Ny: tổng hợp Phụ lục H và nhật ký AI.
- Phạm Hoài Thương: kịch bản demo, tài liệu tham khảo và kết quả đạt được.
- Hồ Gia Bảo: hướng dẫn cài đặt, vận hành và minh chứng mã nguồn.
- Dương Thuý Hiền: kịch bản demo và tài liệu tham khảo.
- Nguyễn Thị Hoài Thương: lời cảm ơn và lời mở đầu.
- Các thành viên còn lại: rà soát nội dung thuộc phần việc được phân công.

**Tài liệu đối chiếu:** Báo cáo cuối kỳ, README, tài liệu cài đặt, repository và Phụ lục H.

---

# 8. TỔNG HỢP PHẠM VI SỬ DỤNG AI THEO THÀNH VIÊN

Phần này tổng hợp 62 mục nhiệm vụ tương ứng với nội dung khai báo trong Bảng H.1 của báo cáo mới nhất. Các nhiệm vụ được nhóm theo từng thành viên để thuận tiện đối chiếu với phạm vi công việc được phân công.

Mỗi dòng thể hiện một nhiệm vụ có sử dụng AI hỗ trợ, không mặc nhiên đại diện cho một phiên hội thoại AI độc lập. Công cụ được ghi nhận theo Bảng H.1; việc sử dụng Google Antigravity chỉ được gán cho những thành viên và nhiệm vụ có khai báo tương ứng.

## 8.1. Siu Đen Ny

**Công cụ:** ChatGPT, Gemini.

| Mã | Mục báo cáo hoặc nhiệm vụ | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|
| H01 | 2.1. Tổng quan về hệ thống BakeMate | Hệ thống hóa mô hình kinh doanh B2C, đối tượng sử dụng và quy trình hoạt động. | Đối chiếu mô hình với định hướng BakeMate; chỉnh sửa quy trình nghiệp vụ và quyền hạn Customer, Super Admin, Admin, Staff. |
| H02 | 3.2.2. Thiết kế giao diện Mobile | Tham khảo bố cục, phân cấp thông tin và luồng thao tác trên thiết bị di động. | Trực tiếp thiết kế, chỉnh sửa Figma; kiểm tra tính nhất quán giữa màn hình và luồng mua sắm. |
| H03 | 4.1.2. Các công nghệ sử dụng | Giải thích đặc điểm, vai trò và sự phối hợp giữa HTML5, CSS3, JavaScript, PHP và MariaDB. | Đối chiếu với công nghệ thực tế; điều chỉnh thuật ngữ và loại bỏ thông tin không phù hợp. |
| H04 | 4.5. Tích hợp và hoàn thiện website | Tham khảo phương pháp kiểm tra liên kết, đồng bộ giao diện và khả năng tương thích đa thiết bị. | Kiểm tra liên kết, điều hướng, bố cục và khả năng hiển thị; ghi nhận vấn đề cần điều chỉnh. |
| H05 | 4.7. Tích hợp API và các dịch vụ bên thứ ba | Hệ thống hóa vai trò, ưu điểm, hạn chế, rủi ro và khả năng mở rộng của dịch vụ tích hợp. | Đối chiếu tài liệu kỹ thuật và minh chứng; điều chỉnh nội dung theo trạng thái hoạt động thực tế. |
| H06 | Phụ lục H. Khai báo sử dụng AI | Tham khảo cấu trúc bảng khai báo, phạm vi hỗ trợ và phương pháp kiểm chứng kết quả AI. | Đối chiếu bảng phân công, rà soát nội dung khai báo và tổng hợp thông tin sử dụng AI của từng thành viên. |

---

## 8.2. Phạm Hoài Thương

**Công cụ:** ChatGPT, Gemini.

| Mã | Mục báo cáo hoặc nhiệm vụ | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|
| H07 | 1.4. Phương pháp thực hiện | Hỗ trợ tổ chức nội dung về phương pháp thu thập thông tin, phân tích nghiệp vụ, thiết kế và kiểm thử. | Rà soát trình tự thực hiện và điều chỉnh theo các giai đoạn phát triển thực tế. |
| H08 | 1.5. Phạm vi nghiên cứu | Tham khảo cách xác định giới hạn nội dung, đối tượng, thời gian và phạm vi kỹ thuật. | Đối chiếu phạm vi nghiên cứu với chức năng và công nghệ triển khai; điều chỉnh nội dung chưa thống nhất. |
| H09 | 3.1. Phân tích và lựa chọn layout | Gợi ý tiêu chí lựa chọn bố cục, tổ chức thông tin và phân chia khu vực chức năng. | Đánh giá, lựa chọn phương án dựa trên yêu cầu nghiệp vụ, khách hàng mục tiêu và nhận diện BakeMate. |
| H10 | 3.2.1. Thiết kế giao diện Desktop | Tham khảo cách tổ chức bố cục Desktop và tiêu chí đánh giá giao diện người dùng. | Rà soát Figma, điều chỉnh bố cục và kiểm tra tính nhất quán của các thành phần. |
| H11 | Đặc tả giao diện quản trị | Hệ thống hóa chức năng và luồng thao tác của Super Admin, Admin và Staff. | Chỉnh sửa đặc tả theo giao diện, chức năng và phạm vi quyền hạn thực tế. |
| H12 | 4.7. Tích hợp API và các dịch vụ bên thứ ba | Giải thích kiến trúc tích hợp, phương thức kết nối, xác thực, phản hồi và bảo mật API. | Kiểm tra tài liệu nhà cung cấp, đối chiếu mã nguồn và minh chứng; điều chỉnh trạng thái tích hợp. |
| H13 | 4.8. Kiểm thử website | Gợi ý xây dựng Test Case, dữ liệu đầu vào, kết quả mong đợi và trường hợp ngoại lệ. | Rà soát kịch bản, đối chiếu kết quả thực tế và điều chỉnh đánh giá dựa trên minh chứng. |
| H14 | 5.1. Kết quả đạt được | Hỗ trợ tổ chức nội dung tổng kết kết quả nghiên cứu, thiết kế và phát triển hệ thống. | Đối chiếu với mục tiêu, chức năng đã triển khai và kết quả kiểm thử; loại bỏ nhận định chưa có căn cứ. |
| H15 | Kịch bản demo và tài liệu tham khảo | Hỗ trợ biên tập nội dung trình diễn website và chuẩn hóa hình thức trích dẫn. | Điều chỉnh kịch bản theo chức năng thực tế; kiểm tra tài liệu gốc và định dạng APA 7. |

---

## 8.3. Hồ Gia Bảo

**Công cụ:** ChatGPT, Gemini, Google Antigravity.

| Mã | Mục báo cáo hoặc nhiệm vụ | Công cụ AI | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|---|
| H16 | 4.1.1. Cấu trúc thư mục và mã nguồn | ChatGPT, Gemini | Tham khảo phương pháp tổ chức thư mục, phân chia tệp và giải thích vai trò các thành phần mã nguồn. | Đối chiếu cây thư mục với repository; điều chỉnh mô tả theo cấu trúc thực tế. |
| H17 | 4.3. Xây dựng giao diện website | ChatGPT, Gemini, Google Antigravity | Tham khảo mã HTML, CSS, JavaScript; rà soát cấu trúc mã nguồn và nhận diện một số lỗi hiển thị. | Chỉnh sửa mã theo Figma và cấu trúc dự án; kiểm tra kết quả hiển thị, tương tác trước khi tích hợp. |
| H18 | 4.4. Xây dựng chức năng bằng JavaScript | ChatGPT, Gemini, Google Antigravity | Tham khảo thuật toán, giải thích mã, phương án debug và refactor; gợi ý vị trí lỗi. | Kiểm tra logic tìm kiếm, lọc, giỏ hàng và Recipe-to-Cart; rà soát dữ liệu, công thức tính toán và chạy thử. |
| H19 | 4.5. Tích hợp và hoàn thiện website | ChatGPT, Gemini, Google Antigravity | Tham khảo xử lý lỗi liên kết, đồng bộ giao diện và kết nối chức năng; rà soát các tệp mã nguồn liên quan. | Kiểm tra phối hợp Frontend–Backend, liên kết trang và thay đổi mã trước khi cập nhật GitHub. |
| H20 | 4.6. Triển khai website và thiết lập Hosting | ChatGPT, Gemini, Google Antigravity | Hỗ trợ tìm hiểu cấu hình Hosting, kết nối MariaDB, biến môi trường và nhận diện nguyên nhân lỗi. | Kiểm tra cấu hình, đường dẫn, kết nối cơ sở dữ liệu và kết quả vận hành trên Hosting. |
| H21 | Tích hợp chức năng thanh toán | ChatGPT, Gemini | Nghiên cứu phương thức kết nối VietQR, VNPay Sandbox và xử lý dữ liệu phản hồi giao dịch. | Đối chiếu tài liệu kỹ thuật, logic xử lý đơn hàng và phân biệt mô phỏng với giao dịch thực tế. |
| H22 | Phụ lục. Hướng dẫn cài đặt và demo | ChatGPT, Gemini | Hỗ trợ tổ chức tài liệu hướng dẫn cài đặt, vận hành và trình bày minh chứng mã nguồn. | Rà soát hướng dẫn theo môi trường dự án; kiểm tra đường dẫn, cấu hình và tài liệu đính kèm. |

---

## 8.4. Trần Lê Như Hậu

**Công cụ:** ChatGPT, Gemini.

| Mã | Mục báo cáo hoặc nhiệm vụ | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|
| H23 | 2.3. Phân tích yêu cầu chức năng | Hỗ trợ xác định tác nhân, xây dựng Use Case, phân tích luồng chính, luồng thay thế và ngoại lệ. | Rà soát Use Case theo yêu cầu nghiệp vụ, đối tượng sử dụng và hành vi thực tế của hệ thống. |
| H24 | 2.4. Mô tả chức năng website | Hệ thống hóa chức năng khách hàng, quản trị viên và nghiệp vụ Recipe-to-Cart. | Kiểm tra mô tả chức năng, điều kiện thực hiện và quy tắc nghiệp vụ. |
| H25 | 3.2.2. Thiết kế giao diện Mobile | Tham khảo cách tổ chức bố cục màn hình nhỏ, thành phần giao diện và thao tác mua sắm. | Trực tiếp thiết kế, chỉnh sửa Figma; kiểm tra tính nhất quán giữa các màn hình. |
| H26 | 4.2.2. Sơ đồ ERD tổng thể | Hỗ trợ giải thích thực thể, mối quan hệ và phương pháp tổ chức dữ liệu. | Đối chiếu ERD với dữ liệu sản phẩm, công thức, nguyên liệu, giỏ hàng và đơn hàng. |
| H27 | 4.2.3. Cấu trúc các bảng dữ liệu | Gợi ý cách mô tả thuộc tính, kiểu dữ liệu, khóa chính, khóa ngoại và quan hệ giữa bảng. | Kiểm tra tên trường, kiểu dữ liệu, khóa và quan hệ dựa trên tệp SQL. |
| H28 | 4.4. Xây dựng chức năng bằng JavaScript | Tham khảo logic quy đổi khẩu phần, định lượng nguyên liệu và quy cách đóng gói. | Rà soát công thức tính, đơn vị đo, số lượng cần mua và trường hợp ngoại lệ của Recipe-to-Cart. |
| H29 | 4.9. Khảo sát và đánh giá trải nghiệm người dùng | Gợi ý câu hỏi khảo sát, phân nhóm phản hồi và phương pháp xác định yêu cầu cải tiến. | Điều chỉnh biểu mẫu theo mục tiêu nghiên cứu; đối chiếu nhận định với dữ liệu phản hồi thực tế. |
| H30 | 5.2. Hạn chế của hệ thống | Hỗ trợ xác định tiêu chí đánh giá hạn chế về chức năng, kỹ thuật và trải nghiệm. | Đối chiếu với trạng thái triển khai, kết quả kiểm thử và các vấn đề ghi nhận. |
| H31 | 5.3. Hướng phát triển | Tham khảo phương án mở rộng chức năng, nâng cao hiệu suất và cải thiện trải nghiệm người dùng. | Lựa chọn hướng phát triển phù hợp với hạn chế, kiến trúc và khả năng mở rộng của BakeMate. |

---

## 8.5. Nguyễn Thị Hoài Thương

**Công cụ:** ChatGPT, Gemini, Google Antigravity.

| Mã | Mục báo cáo hoặc nhiệm vụ | Công cụ AI | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|---|
| H32 | 1.2. Mục tiêu nghiên cứu | ChatGPT, Gemini | Hỗ trợ diễn đạt mục tiêu tổng quát, mục tiêu cụ thể và định hướng phát triển đề tài. | Điều chỉnh mục tiêu theo phạm vi nghiên cứu và chức năng thực tế của BakeMate. |
| H33 | 1.3. Đối tượng nghiên cứu | ChatGPT, Gemini | Gợi ý phân loại nhóm người dùng, nghiệp vụ và thành phần hệ thống. | Đối chiếu đối tượng với vai trò, chức năng và quy trình nghiệp vụ của website. |
| H34 | 3.1. Phân tích và lựa chọn layout | ChatGPT, Gemini | Tham khảo phương án bố cục, phân cấp thông tin và lựa chọn thành phần giao diện. | Đánh giá bố cục theo yêu cầu chức năng, nhận diện và khách hàng mục tiêu. |
| H35 | 3.2.1. Thiết kế giao diện Desktop | ChatGPT, Gemini | Tham khảo bố cục, thành phần giao diện và luồng tương tác trên máy tính. | Trực tiếp thiết kế, rà soát và chỉnh sửa Figma; kiểm tra tính nhất quán giữa các màn hình. |
| H36 | 4.2.1. Tổng quan cơ sở dữ liệu | ChatGPT, Gemini | Giải thích vai trò cơ sở dữ liệu, phương thức lưu trữ, truy xuất và kết nối dữ liệu. | Đối chiếu với MariaDB, cấu trúc dữ liệu và phương thức kết nối của dự án. |
| H37 | 4.2.4. Xây dựng cấu trúc Backend | ChatGPT, Gemini, Google Antigravity | Giải thích kiến trúc MVC; hỗ trợ tra cứu và xác định các thành phần mã nguồn liên quan. | Đối chiếu Model, View, Controller, Routes với mã PHP; điều chỉnh mô tả kiến trúc. |
| H38 | 4.2.5. Xử lý nghiệp vụ phía máy chủ | ChatGPT, Gemini, Google Antigravity | Tham khảo phương án xử lý dữ liệu, xác thực, kiểm tra điều kiện nghiệp vụ và rà soát mã PHP. | Kiểm tra dữ liệu đầu vào, phản hồi Backend và logic nghiệp vụ. |
| H39 | 4.4. Xây dựng chức năng bằng JavaScript | ChatGPT, Gemini | Tham khảo cách kiểm tra dữ liệu đầu vào, xử lý tương tác và cập nhật giao diện. | Rà soát điều kiện xử lý, thông báo lỗi và phản hồi khi người dùng thao tác. |
| H40 | Nghiên cứu API và xác thực tài khoản | ChatGPT, Gemini | Tìm hiểu Provinces Open API, Google OAuth 2.0, PHPMailer, SMTP và Cloudflare Turnstile. | Đối chiếu tài liệu kỹ thuật, minh chứng xác thực và trạng thái triển khai của từng dịch vụ. |
| H41 | Lời cảm ơn và lời mở đầu | ChatGPT, Gemini | Hỗ trợ biên tập câu chữ, tổ chức nội dung giới thiệu và bố cục trình bày. | Chỉnh sửa văn phong, kiểm tra tên đề tài, mục tiêu và phạm vi triển khai thực tế. |

---

## 8.6. Dương Thuý Hiền

**Công cụ:** ChatGPT, Gemini, Google Antigravity.

| Mã | Mục báo cáo hoặc nhiệm vụ | Công cụ AI | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|---|
| H42 | 2.2. Phân tích các website thương mại điện tử tương tự | ChatGPT, Gemini | Xây dựng tiêu chí so sánh giao diện, chức năng, ưu điểm, hạn chế và đặc điểm có thể áp dụng. | Đối chiếu website tham khảo; điều chỉnh đề xuất theo mô hình BakeMate. |
| H43 | 4.1.1. Cấu trúc thư mục và mã nguồn | ChatGPT, Gemini, Google Antigravity | Giải thích vai trò thành phần hệ thống; hỗ trợ tra cứu cấu trúc thư mục và mối liên hệ giữa các tệp. | Kiểm tra cây thư mục, tệp mã nguồn trên GitHub và chỉnh mô tả theo cấu trúc thực tế. |
| H44 | 4.2.1. Tổng quan cơ sở dữ liệu | ChatGPT, Gemini | Hệ thống hóa kiến thức về tổ chức, lưu trữ và truy xuất dữ liệu trong website thương mại điện tử. | Đối chiếu với MariaDB và cấu trúc dữ liệu sử dụng trong BakeMate. |
| H45 | 4.2.4. Xây dựng cấu trúc Backend | ChatGPT, Gemini | Tham khảo tổ chức kiến trúc MVC, phân chia thành phần xử lý và kết nối cơ sở dữ liệu. | Rà soát mô tả với mã PHP, Controller, Model và thành phần xử lý liên quan. |
| H46 | 4.2.5. Xử lý nghiệp vụ phía máy chủ | ChatGPT, Gemini | Giải thích quy trình tiếp nhận yêu cầu, xử lý dữ liệu, trả phản hồi và ngoại lệ. | Đối chiếu mô tả với quy trình xử lý và điều kiện nghiệp vụ thực tế. |
| H47 | 4.6. Triển khai website và thiết lập Hosting | ChatGPT, Gemini, Google Antigravity | Tham khảo cấu hình Hosting, kết nối MariaDB, biến môi trường và nhận diện nguyên nhân lỗi. | Kiểm tra cấu hình, đường dẫn, kết nối cơ sở dữ liệu và kết quả vận hành trên Hosting. |
| H48 | Nghiên cứu API vận chuyển và chatbot | ChatGPT, Gemini | Tìm hiểu GHN Express API, phương thức điều phối chatbot, xử lý phản hồi và trường hợp dịch vụ không khả dụng. | Đối chiếu tài liệu API; phân biệt tra cứu nội bộ với phản hồi từ dịch vụ AI bên ngoài. |
| H49 | Kịch bản demo và tài liệu tham khảo | ChatGPT, Gemini | Hỗ trợ biên tập nội dung trình diễn website, rà soát lập luận và hình thức trích dẫn. | Đối chiếu kịch bản demo với chức năng đã triển khai; kiểm tra tài liệu gốc và chỉnh sửa nội dung tham khảo. |

---

## 8.7. Trần Thị Bảo Ngọc

**Công cụ:** ChatGPT, Gemini.

| Mã | Mục báo cáo hoặc nhiệm vụ | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|
| H50 | 1.1. Lý do chọn đề tài | Hệ thống hóa bối cảnh thương mại điện tử và khó khăn trong việc mua nguyên liệu, dụng cụ làm bánh. | Kiểm tra số liệu theo tài liệu gốc; chỉnh lập luận theo vấn đề thực tiễn và giá trị BakeMate hướng đến. |
| H51 | 2.3. Phân tích yêu cầu chức năng | Gợi ý xác định tác nhân, xây dựng Use Case và phân tích luồng nghiệp vụ. | Rà soát, điều chỉnh Use Case theo chức năng, yêu cầu và phạm vi hoạt động thực tế. |
| H52 | 3.1. Phân tích và lựa chọn layout | Tham khảo tiêu chí lựa chọn bố cục, phân chia khu vực hiển thị và tổ chức nội dung. | Đánh giá bố cục theo nhu cầu người dùng, yêu cầu nghiệp vụ và nhận diện BakeMate. |
| H53 | 3.2.1. Thiết kế giao diện Desktop | Gợi ý tổ chức thành phần giao diện và phân cấp thông tin trên màn hình máy tính. | Trực tiếp thiết kế, rà soát Figma và đối chiếu với giao diện website tương ứng. |
| H54 | 4.2.2. Sơ đồ ERD tổng thể | Giải thích thực thể, thuộc tính và mối quan hệ giữa các nhóm dữ liệu. | Đối chiếu ERD với cấu trúc dữ liệu, quy trình nghiệp vụ và tính nhất quán giữa thực thể. |
| H55 | 4.2.3. Cấu trúc các bảng dữ liệu | Tham khảo cách trình bày thuộc tính, kiểu dữ liệu, khóa chính và khóa ngoại. | Kiểm tra tên trường, kiểu dữ liệu, khóa và quan hệ dựa trên tệp SQL. |
| H56 | 4.3. Xây dựng giao diện website | Hỗ trợ tổ chức nội dung mô tả trang, thành phần giao diện và quá trình hiện thực hóa website. | Đối chiếu với Figma, website và ảnh minh chứng; chỉnh sửa mô tả chưa khớp. |
| H57 | 4.9. Khảo sát và đánh giá trải nghiệm người dùng | Gợi ý câu hỏi về thói quen mua sắm, khó khăn và phương pháp phân nhóm phản hồi. | Điều chỉnh biểu mẫu; đối chiếu nhận định, đề xuất cải tiến với dữ liệu thực tế. |
| H58 | Quản lý Issues | Hỗ trợ diễn đạt nội dung mô tả lỗi, phân loại vấn đề và yêu cầu cải tiến hệ thống. | Đối chiếu Issues với lỗi hoặc yêu cầu thay đổi đã ghi nhận; điều chỉnh mô tả để thuận tiện theo dõi. |

---

## 8.8. Vũ Ngọc Minh Thư

**Công cụ:** ChatGPT, Gemini.

| Mã | Mục báo cáo hoặc nhiệm vụ | Nội dung AI hỗ trợ | Nội dung sinh viên kiểm tra, chỉnh sửa |
|---|---|---|---|
| H59 | 2.2. Phân tích các website thương mại điện tử tương tự | Gợi ý tiêu chí so sánh UI/UX, hệ thống danh mục, chức năng mua sắm và cách tổ chức thông tin sản phẩm. | Đối chiếu với Beemart, Abby và Foodland; lựa chọn đặc điểm phù hợp với mô hình BakeMate. |
| H60 | 4.3. Xây dựng giao diện website | Hỗ trợ diễn đạt chức năng các trang và tham khảo tiêu chí kiểm tra khả năng hiển thị. | Đối chiếu với giao diện website, Figma và hình ảnh minh chứng; điều chỉnh nội dung chưa chính xác. |
| H61 | Đặc tả giao diện quản trị | Gợi ý cấu trúc Dashboard và mô tả chức năng quản lý sản phẩm, công thức, đơn hàng và hỗ trợ khách hàng. | Rà soát, chỉnh sửa đặc tả theo chức năng và quyền hạn của Super Admin, Admin và Staff. |
| H62 | Rà soát và phản hồi giao diện website | Tham khảo tiêu chí đánh giá bố cục, màu sắc, hình ảnh, kiểu chữ, tính nhất quán và thao tác người dùng. | Kiểm tra giao diện thực tế, ghi nhận vấn đề về hiển thị và trải nghiệm; tổng hợp phản hồi để nhóm xem xét. |

---

---

# 9. TỔNG HỢP PHẢN BIỆN VÀ QUYẾT ĐỊNH CỦA NHÓM

Nhóm không áp dụng nguyên trạng mọi đề xuất từ AI. Các nội dung được xem xét theo yêu cầu nghiệp vụ, cấu trúc kỹ thuật, phạm vi học phần và kết quả kiểm tra thực tế của BakeMate.

| STT | Nội dung | Vấn đề hoặc đề xuất cần kiểm chứng | Quyết định của nhóm |
|---|---|---|---|
| 1 | Mô hình và phân quyền | Cần phân biệt quyền của Guest, Customer, Super Admin, Admin và Staff. | Mô tả quyền theo chức năng và phạm vi truy cập thực tế; không gộp các vai trò có trách nhiệm khác nhau. |
| 2 | Smart Recipe-to-Cart | Cần kiểm tra quy đổi khẩu phần, đơn vị đo, quy cách đóng gói, tồn kho và lượng dư. | Đối chiếu với RecipeEntity và các lớp tính toán; ghi nhận giới hạn tự động chuyển sang quy cách khác. |
| 3 | Pantry Memory | Nguyên liệu người dùng đã có cần được loại trừ khỏi danh sách mua. | Đối chiếu trạng thái tủ nguyên liệu với kết quả tính toán và chi phí combo. |
| 4 | Giỏ hàng theo công thức | Các sản phẩm từ cùng công thức cần được phân biệt với sản phẩm mua lẻ. | Sử dụng `recipe_group_id` để nhóm combo; kiểm tra thao tác chọn, xóa và cập nhật nhóm. |
| 5 | Cơ sở dữ liệu | Mô tả ERD, tên trường và quan hệ có thể không khớp với tệp SQL. | Đối chiếu sơ đồ ERD với cấu trúc 34 bảng và dữ liệu thực tế. |
| 6 | Giao diện | Thiết kế Figma và website có thể khác nhau giữa Desktop, Mobile và từng vai trò. | Kiểm tra từng nhóm màn hình, không kết luận toàn bộ giao diện đạt chỉ dựa trên ảnh minh họa. |
| 7 | Thanh toán | Có mã nguồn hoặc giao diện thanh toán không đồng nghĩa giao dịch thật đã thành công. | Phân biệt COD, VietQR demo, VNPay Sandbox và adapter đối soát mô phỏng. |
| 8 | Vận chuyển | Lớp xử lý phí giao hàng nội bộ không đồng nghĩa đã kết nối GHN Express API. | Ghi rõ trạng thái ShippingService nội bộ; chưa xác nhận tạo vận đơn trực tiếp qua GHN. |
| 9 | Xác thực và bảo mật | Kết quả kiểm thử adapter không tự chứng minh dịch vụ đã hoạt động đầu cuối trên Hosting. | Ghi riêng kết quả OTP 4/4, OAuth 11/11 và Turnstile 8/8 trong môi trường kiểm thử; nêu giới hạn xác minh Hosting. |
| 10 | AI Chatbot | Phản hồi từ dữ liệu nội bộ có thể bị nhầm với phản hồi từ Gemini hoặc Hugging Face. | Chỉ ghi nhận `local_catalog` đã phản hồi trên Hosting; chưa xác nhận cuộc gọi mô hình AI bên ngoài. |
| 11 | Hosting | Kết quả triển khai trực tuyến không chứng minh mọi dịch vụ tích hợp đều hoạt động. | Đối chiếu từng chức năng với hồ sơ alwaysdata, Pull Request #156 và kết quả kiểm tra. |
| 12 | Kiểm thử | Không được cộng kết quả QA cô lập vào kết quả Hosting hoặc ghi PASS khi chưa có thao tác kiểm chứng. | Giữ riêng trạng thái từng Test Case và môi trường; ghi rõ trường hợp chưa đạt hoặc chưa rõ. |
| 13 | Khảo sát | Không phải toàn bộ người tham gia đều trực tiếp truy cập website. | Nêu rõ 22/54 người từng truy cập và 32 người đánh giá dựa trên hình ảnh giao diện. |
| 14 | Giao diện quản trị | Bộ lọc ngày trên Dashboard Admin có lỗi bố cục trong kết quả kiểm thử. | Giữ trạng thái FAIL UI cho đến khi có kết quả kiểm tra lại. |
| 15 | Tài liệu và minh chứng | Nội dung demo, hướng dẫn và kết luận có thể vượt quá chức năng đã triển khai. | Chỉ mô tả chức năng, kết quả và trạng thái có tài liệu hoặc minh chứng đối chiếu. |

---

---

# 10. NGUYÊN TẮC KIỂM CHỨNG VÀ BẢO MẬT

## 10.1. Kiểm chứng thông tin nghiên cứu

Các khái niệm, số liệu, thông tin kỹ thuật và tài liệu tham khảo do AI đề xuất phải được đối chiếu với nguồn phù hợp. Những thông tin liên quan đến công nghệ và dịch vụ bên thứ ba cần ưu tiên tài liệu chính thức của nhà cung cấp.

Không sử dụng tài liệu tham khảo không tồn tại, số liệu chưa xác minh hoặc nhận định không có căn cứ. Các nội dung về mô hình B2C, yêu cầu chức năng, cơ sở dữ liệu và quy trình nghiệp vụ phải thống nhất với báo cáo BakeMate.

## 10.2. Kiểm chứng mã nguồn

Mã nguồn có sử dụng AI hỗ trợ phải được thành viên phụ trách:

- Đọc và hiểu nguyên lý hoạt động.
- Rà soát cấu trúc, điều kiện xử lý và dữ liệu đầu vào.
- Kiểm tra sự tương thích với kiến trúc MVC và cơ sở dữ liệu.
- Đối chiếu logic nghiệp vụ với yêu cầu hệ thống.
- Điều chỉnh theo quy ước và cấu trúc dự án.
- Chạy thử trước khi tích hợp hoặc cập nhật lên repository.
- Kiểm tra ảnh hưởng của thay đổi đối với các chức năng liên quan.

Google Antigravity có thể hỗ trợ tra cứu mã nguồn và gợi ý vị trí lỗi, nhưng không thay thế trách nhiệm đọc, hiểu, chỉnh sửa và kiểm thử của sinh viên.

## 10.3. Kiểm chứng giao diện

Các đề xuất thiết kế được đối chiếu với:

- Bản thiết kế Figma.
- Nhận diện thương hiệu BakeMate.
- Yêu cầu nghiệp vụ và quyền hạn của từng vai trò.
- Giao diện thực tế trên trình duyệt.
- Kết quả kiểm tra Desktop và Mobile.
- Ảnh minh chứng tương ứng với phiên bản được kiểm tra.

Không kết luận toàn bộ chức năng đạt chỉ dựa trên ảnh giao diện. Những trường hợp có lỗi hiển thị hoặc chưa có kết quả kiểm tra lại phải được giữ đúng trạng thái trong báo cáo.

## 10.4. Kiểm chứng API và dịch vụ bên thứ ba

Nhóm phân biệt ba trạng thái:

| Trạng thái | Ý nghĩa |
|---|---|
| Đã xây dựng thành phần tích hợp | Mã nguồn, adapter hoặc giao diện hỗ trợ kết nối đã được phát triển. |
| Đã kiểm thử mô phỏng | Thành phần được kiểm tra bằng dữ liệu, adapter hoặc môi trường mô phỏng; chưa chứng minh giao dịch hay kết nối thực tế. |
| Đã xác minh hoạt động thực tế | Có minh chứng cho thấy chức năng hoạt động với dịch vụ tương ứng trên môi trường triển khai. |

Theo bảng tổng hợp trạng thái dịch vụ trong báo cáo mới nhất:

| Dịch vụ | Trạng thái được ghi nhận | Giới hạn xác minh |
|---|---|---|
| Google Maps Embed (iframe) | Đã xác minh hiển thị trên Hosting. | Không đồng nghĩa đã sử dụng Maps API nâng cao. |
| Provinces Open API | Đã nghiên cứu phương án. | Chưa xác nhận kết nối trực tiếp. |
| GHN Express API | Hệ thống đang sử dụng ShippingService nội bộ. | Chưa xác nhận kết nối trực tiếp để tạo vận đơn. |
| VietQR | Có giao diện hiển thị/demo. | Chưa có bằng chứng tự động đối soát thanh toán. |
| VNPay Sandbox | Có adapter và đã kiểm thử mô phỏng. | Chưa có giao dịch thật trên Hosting. |
| Casso API và SePay API | Có adapter, kiểm thử mô phỏng. | Chưa xác nhận giao dịch thực tế trên Hosting. |
| PHPMailer và SMTP | Adapter OTP 4/4 PASS. | Việc gửi thư thật qua SMTP trên Hosting chưa có bằng chứng thống nhất. |
| Google OAuth 2.0 | Adapter OAuth 11/11 PASS. | Chưa xác minh đăng nhập thật với nhà cung cấp trên Hosting. |
| Cloudflare Turnstile | Adapter 8/8 PASS trong QA. | Secret Key trên Hosting cần đối chiếu; luồng tạo liên hệ ghi nhận chưa đạt. |
| Google Gemini API và Hugging Face | Có chế độ tích hợp trong thiết kế hệ thống. | Chưa xác minh cuộc gọi mô hình thật trên Hosting. |
| Chatbot `local_catalog` | Có phản hồi từ dữ liệu nội bộ trên Hosting. | Không được xem là bằng chứng Gemini hoặc Hugging Face đã phản hồi. |

Các trạng thái trên phải được giữ đúng khi biên tập báo cáo, kịch bản demo và nhật ký AI. Không sử dụng kết quả adapter mô phỏng để khẳng định giao dịch tài chính hoặc kết nối dịch vụ thật đã thành công.

## 10.5. Minh chứng đối chiếu

| Nhóm công việc | Minh chứng phù hợp |
|---|---|
| Phân tích nghiệp vụ | Yêu cầu chức năng, Use Case, đặc tả và báo cáo. |
| Thiết kế giao diện | File Figma, ảnh giao diện Desktop/Mobile và đặc tả quản trị. |
| Cấu trúc hệ thống | Repository, cây thư mục và mã nguồn PHP. |
| Cơ sở dữ liệu | ERD, tệp SQL và cấu trúc bảng MariaDB. |
| Phát triển mã nguồn | Tệp mã nguồn, Commit và Pull Request. |
| Quản lý lỗi | GitHub Issues và nội dung xử lý vấn đề. |
| Tích hợp API | Tài liệu nhà cung cấp, cấu hình đã ẩn thông tin nhạy cảm và kết quả kiểm thử. |
| Kiểm thử | Test Case, kết quả chạy thử, môi trường kiểm thử và ảnh minh chứng. |
| Triển khai | Hồ sơ Hosting alwaysdata, kết quả truy cập và tài liệu cấu hình. |
| Khảo sát | Biểu mẫu, dữ liệu phản hồi và cách phân loại người đã truy cập website. |
| Hoàn thiện báo cáo | Báo cáo cuối kỳ, README, hướng dẫn cài đặt, demo và Phụ lục H. |

Lịch sử Commit, Pull Request và Issues hỗ trợ đối chiếu quá trình phát triển nhưng không tự động chứng minh một đoạn mã được tạo bởi AI hoặc một thành viên đã sử dụng AI ở một thời điểm cụ thể. Chỉ ghi mã Commit, Pull Request hoặc ngày sử dụng khi đã xác định được dữ liệu tương ứng.

## 10.6. Bảo mật thông tin

Nhóm không công khai trong nhật ký hoặc tài liệu báo cáo:

- Mật khẩu tài khoản và thông tin đăng nhập.
- API Key, Secret Key và Access Token.
- Thông tin xác thực Hosting.
- Thông tin kết nối cơ sở dữ liệu có chứa dữ liệu nhạy cảm.
- Nội dung tệp `.env`.
- Thông tin thanh toán hoặc dữ liệu cá nhân của khách hàng.
- Nội dung nhạy cảm trong lịch sử hội thoại AI.

Các thông tin cấu hình cần được che hoặc loại bỏ trước khi chia sẻ ảnh chụp, mã nguồn và tài liệu minh chứng.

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
| Prompt | Yêu cầu nguyên văn hoặc bản tóm tắt trung thực. |
| Kết quả AI | Nội dung, phương án hoặc thay đổi được AI hỗ trợ. |
| Phản biện | Những vấn đề cần kiểm tra hoặc điều chỉnh. |
| Quyết định của nhóm | Nội dung áp dụng, chỉnh sửa hoặc loại bỏ. |
| Kiểm chứng | Công việc sinh viên trực tiếp kiểm tra. |
| Minh chứng | Commit, Pull Request, Issue, Test Case hoặc tài liệu tương ứng. |

Không bổ sung ngày sử dụng, đường dẫn hội thoại, kết quả kiểm thử hoặc mã Commit giả khi không có thông tin xác minh.

---

# 11. CAM KẾT VỀ TÍNH TRUNG THỰC HỌC THUẬT

Nhóm 03 cam kết sử dụng ChatGPT, Gemini và Google Antigravity với mục đích hỗ trợ quá trình học tập, nghiên cứu, thiết kế và phát triển website BakeMate. Việc sử dụng AI không thay thế trách nhiệm chuyên môn của các thành viên.

Mỗi sinh viên có trách nhiệm hiểu, kiểm tra, giải thích và chỉnh sửa những nội dung hoặc mã nguồn thuộc phạm vi công việc được phân công. Các đề xuất của AI chỉ được sử dụng sau khi đã được xem xét về tính phù hợp với yêu cầu nghiệp vụ, kiến trúc hệ thống và kết quả triển khai thực tế.

Nhóm cam kết:

- Khai báo trung thực các công cụ AI đã sử dụng.
- Phân biệt nội dung AI hỗ trợ với công việc sinh viên trực tiếp thực hiện.
- Không sử dụng AI để che giấu mức độ đóng góp thực tế.
- Không tạo số liệu khảo sát, phản hồi người dùng hoặc kết quả kiểm thử giả.
- Không tạo hình ảnh minh chứng, lịch sử Commit hoặc Pull Request giả.
- Không khẳng định dịch vụ API hoạt động thực tế nếu chưa có bằng chứng.
- Kiểm tra các nội dung, mã nguồn và giải pháp kỹ thuật được AI hỗ trợ.
- Tôn trọng quyền sở hữu trí tuệ và quy định trích dẫn.
- Bảo mật thông tin cá nhân và thông tin kỹ thuật nhạy cảm.
- Chịu trách nhiệm đối với nội dung báo cáo và kết quả cuối cùng của đồ án.

Các thành viên có trách nhiệm rà soát phạm vi khai báo của mình, xác nhận công cụ được sử dụng và bổ sung minh chứng khi có dữ liệu thực tế. Những nội dung chưa được xác minh phải được ghi nhận đúng giới hạn, không trình bày như kết quả đã hoàn tất.

---

# 12. KẾT LUẬN

Trong quá trình thực hiện đồ án BakeMate, ChatGPT, Gemini và Google Antigravity được sử dụng để hỗ trợ phân tích yêu cầu nghiệp vụ, thiết kế giao diện, giải thích công nghệ, rà soát mã nguồn, nghiên cứu cơ sở dữ liệu, tham khảo phương án tích hợp API, kiểm thử và hoàn thiện tài liệu.

Các công cụ AI giúp nhóm hệ thống hóa vấn đề, tham khảo phương án và nhận diện những nội dung cần xem xét trong quá trình phát triển. Tuy nhiên, các đề xuất của AI không được mặc nhiên xem là chính xác hoặc phù hợp với hệ thống. Nhóm thực hiện lựa chọn, kiểm tra và điều chỉnh dựa trên yêu cầu nghiệp vụ, tài liệu kỹ thuật, cấu trúc mã nguồn và kết quả triển khai thực tế.

Nhật ký được giữ theo cấu trúc bản gốc gồm 12 mục, 4 giai đoạn phát triển, các bản ghi AI-001 đến AI-015, 12 nhóm nhiệm vụ full-stack và phần tổng hợp theo tám thành viên. Nội dung đã được cập nhật để thống nhất với báo cáo BakeMate phiên bản mới nhất và Bảng H.1 trong Phụ lục H.

**AI là công cụ hỗ trợ. Nhóm chịu trách nhiệm đối với các quyết định chuyên môn, chất lượng mã nguồn, nội dung báo cáo và kết quả cuối cùng của dự án BakeMate.**

---

**Dự án:** BakeMate

**Thực hiện:** Nhóm 03 – Phát triển ứng dụng Thương mại điện tử

**Đơn vị:** Đại học Kinh tế Thành phố Hồ Chí Minh (UEH)

**Năm thực hiện:** 2026
