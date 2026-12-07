# QUY ƯỚC PHÁT TRIỂN DỰ ÁN BAKEMATE

> Tài liệu quy định các nguyên tắc thống nhất khi thiết kế giao diện, viết mã nguồn, xử lý dữ liệu và phối hợp phát triển website BakeMate.
>
> **Phạm vi áp dụng:** Toàn bộ thành viên tham gia phát triển dự án, bao gồm giao diện khách hàng, trang quản trị và các chức năng Backend.
>
> **Lưu ý:** Tài liệu này bổ sung cho `REQUIREMENTS.md`, không thay thế đặc tả chức năng và yêu cầu phi chức năng của hệ thống.

---

## 1. Nguyên tắc chung

- BakeMate là website thương mại điện tử chuyên kinh doanh nguyên liệu, dụng cụ và phụ kiện làm bánh, kết hợp nội dung công thức với quy trình mua sắm.
- Định hướng trải nghiệm cốt lõi là **Recipe-to-Cart**: người dùng có thể bắt đầu từ công thức, điều chỉnh số phần, xem định lượng, chọn sản phẩm/quy cách phù hợp và thêm các mặt hàng đã chọn vào giỏ.
- Mọi thay đổi phải phục vụ yêu cầu đã thống nhất; không tự ý thay đổi luồng nghiệp vụ cốt lõi hoặc định hướng của website.
- Ưu tiên tận dụng cấu trúc, component, hàm tiện ích và thư viện hiện có. Không tạo thêm cách triển khai thứ hai nếu chức năng tương tự đã tồn tại.
- Không tự ý thay đổi kiến trúc lớn, đổi công nghệ, xóa chức năng đang hoạt động hoặc thay đổi cấu trúc dữ liệu dùng chung khi chưa trao đổi với nhóm.
- Mỗi thay đổi cần có phạm vi rõ ràng, dễ kiểm tra và hạn chế ảnh hưởng đến các trang khác.
- Không đưa dữ liệu giả vào luồng được giới thiệu là dữ liệu thật. Nếu dùng dữ liệu mẫu/demo, cần xác định rõ mục đích và phạm vi sử dụng.

## 2. Quy chuẩn giao diện (UI/UX)

### 2.1. Nhận diện thương hiệu và Design Tokens

Sử dụng thống nhất bảng màu và kiểu chữ của BakeMate:

| Token | Giá trị | Cách sử dụng |
|---|---|---|
| `--primary-color` | `#70452B` | Màu nâu chủ đạo: header, footer, tiêu đề và nội dung quan trọng |
| `--bg-color` | `#FFF8ED` | Nền kem sáng của website |
| `--secondary-color` | `#F2D9A6` | Vàng kem cho viền, nền nhấn nhẹ và trạng thái được chọn |
| `--accent-sub` | `#C88B52` | Caramel cho nội dung phụ, đường viền và chi tiết trang trí |
| `--accent-cta` | `#F59E0B` | Vàng mật ong cho CTA và chi tiết tương tác nổi bật |
| `--font-main` | `'Be Vietnam Pro', sans-serif` | Phông chữ thống nhất trên toàn hệ thống |

Quy tắc sử dụng:

- Ưu tiên dùng CSS variables đã khai báo trong stylesheet chung; không rải mã màu tùy ý ở từng trang.
- Chỉ bổ sung token mới khi thật sự cần thiết và phải đặt tên có ý nghĩa.
- Không dùng màu quá chói hoặc thêm bảng màu mới làm mất nhận diện nâu – kem – caramel.
- Bảo đảm độ tương phản đủ để đọc chữ, giá, trạng thái và thông báo.

### 2.2. Bố cục và thành phần dùng chung

- Các trang cùng phân hệ cần thống nhất cách trình bày header, navigation, footer, container, nút, form, thẻ sản phẩm và thông báo.
- Ưu tiên tái sử dụng thành phần đã có thay vì sao chép markup rồi chỉnh sửa riêng ở từng trang.
- Nội dung chính cần có thứ bậc rõ ràng: tiêu đề trang, tiêu đề khu vực, nội dung, thông tin phụ và CTA.
- Giữ khoảng cách, bo góc, độ rộng nội dung và căn lề nhất quán.
- Không để nội dung bị tràn ngang, đè lên nhau hoặc bị che bởi header cố định.
- Trang quản trị có thể có bố cục riêng phù hợp nghiệp vụ nhưng vẫn phải giữ hệ thống màu, font và quy tắc trạng thái thống nhất.

### 2.3. Header, navigation và footer

- Giữ cấu trúc điều hướng chung giữa các trang; tên menu cần ngắn gọn, dễ hiểu và trỏ đúng địa chỉ.
- Trạng thái trang hiện tại (`active`) phải chính xác.
- Badge số lượng giỏ hàng phải đồng bộ với dữ liệu giỏ hàng thực tế.
- Footer cần thống nhất nội dung và liên kết trên các trang thuộc cùng phân hệ.
- Khi thay đổi header hoặc footer dùng chung, cần kiểm tra tất cả trang đang sử dụng thành phần đó.

### 2.4. Icon, hình ảnh và nội dung

- Không sử dụng emoji làm icon giao diện. Ưu tiên SVG inline hoặc bộ icon đã có trong dự án.
- Không dùng emoji thay cho icon giỏ hàng, tìm kiếm, tài khoản, yêu thích, voucher hoặc điều hướng.
- Hình ảnh sản phẩm cần đúng sản phẩm, rõ nét, không méo tỷ lệ và có kích thước hiển thị nhất quán.
- Dùng thuộc tính `alt` mô tả nội dung ảnh; ảnh trang trí có thể dùng `alt=""`.
- Dùng `object-fit: cover` cho ảnh thẻ sản phẩm khi cần lấp đầy khung; dùng `contain` khi cần hiển thị trọn bao bì hoặc sản phẩm.
- Không tự ý thay ảnh, logo, banner hoặc nội dung thương hiệu nếu chưa có lý do và xác nhận.
- Giá tiền hiển thị theo định dạng Việt Nam, thống nhất đơn vị `₫` hoặc `đ` theo cách đang dùng trong dự án.

### 2.5. Trạng thái giao diện

Các thành phần có tương tác cần thể hiện trạng thái phù hợp:

- Mặc định (`default`).
- Di chuột và nhận focus (`hover`, `focus`).
- Đang được chọn hoặc đang hoạt động (`selected`, `active`).
- Đang tải (`loading`), nếu có xử lý bất đồng bộ.
- Thành công (`success`).
- Lỗi (`error`).
- Không có dữ liệu (`empty state`).
- Vô hiệu hóa (`disabled`).

Thông báo cần nói rõ vấn đề và hướng xử lý. Không chỉ đổi màu mà không có nội dung giải thích.

### 2.6. Responsive

Kiểm tra giao diện tối thiểu tại các mốc tham chiếu:

| Thiết bị | Chiều rộng tham chiếu |
|---|---:|
| Desktop | 1366px |
| Tablet | 768px |
| Mobile | 390px |

- Có thể bổ sung breakpoint khi layout thực tế cần, nhưng phải giữ trải nghiệm liên tục giữa các kích thước.
- Dùng CSS Grid, Flexbox và đơn vị linh hoạt; tránh cố định chiều rộng khiến nội dung tràn trên mobile.
- Trên màn hình nhỏ, menu, lưới sản phẩm, form, bảng, giỏ hàng và khu vực tóm tắt đơn hàng phải được sắp xếp lại hợp lý.
- Nút và vùng chạm cần đủ lớn để thao tác bằng ngón tay.
- Không ẩn chức năng quan trọng chỉ để giải quyết lỗi tràn màn hình.
- Kiểm tra cả nội dung dài, tên sản phẩm dài, ảnh thiếu và dữ liệu rỗng.

## 3. Quy chuẩn HTML

- Ưu tiên HTML5 semantic như `header`, `nav`, `main`, `section`, `article`, `aside` và `footer` khi phù hợp.
- Mỗi trang chỉ nên có một tiêu đề chính `h1`; các cấp tiêu đề phải theo thứ tự hợp lý.
- Dùng `button` cho thao tác và `a` cho điều hướng; không dùng `div` giả làm nút nếu không cần thiết.
- Form phải có `label` gắn với input tương ứng; dùng đúng kiểu input như `email`, `tel`, `number`, `password`.
- Các nút trong form cần khai báo `type` rõ ràng (`button`, `submit`) để tránh submit ngoài ý muốn.
- Dùng các thuộc tính `required`, `min`, `max`, `maxlength`, `autocomplete` phù hợp. Validation phía trình duyệt không thay thế validation phía máy chủ.
- Không đặt nhiều phần tử có cùng `id` trong một trang.
- Tránh inline CSS và inline JavaScript. Đưa style vào stylesheet, logic vào file JS phù hợp.
- Các trang PHP cần escape dữ liệu đầu ra theo ngữ cảnh; không in trực tiếp dữ liệu người dùng vào HTML.
- Liên kết, ảnh, script và stylesheet phải dùng đường dẫn phù hợp với cấu trúc triển khai, tránh đường dẫn tuyệt đối phụ thuộc máy cá nhân.

## 4. Quy chuẩn CSS

### 4.1. Tổ chức CSS

- Ưu tiên stylesheet dùng chung cho token, reset, layout và component được sử dụng trên nhiều trang.
- CSS riêng của một trang hoặc module cần được nhóm rõ ràng, tránh ghi đè tràn lan.
- Không tạo nhiều selector khác nhau cùng điều khiển một component nếu có thể gom về một quy tắc chuẩn.
- Hạn chế `!important`; chỉ dùng khi có lý do kỹ thuật rõ ràng.
- Không dùng inline style để xử lý các trạng thái có thể biểu diễn bằng class.

### 4.2. Đặt tên class

- Dùng tên class mô tả chức năng hoặc thành phần, ưu tiên chữ thường và dấu gạch ngang.
- Có thể dùng quy ước BEM khi component đủ phức tạp, ví dụ: `.product-card`, `.product-card__price`, `.product-card--featured`.
- Tránh tên chung chung như `.box1`, `.text2`, `.left`, `.abc`.
- Class phục vụ JavaScript nên có tiền tố riêng như `.js-add-to-cart`; hạn chế phụ thuộc vào class trình bày để bắt sự kiện.

### 4.3. Tránh xung đột CSS

- Trước khi thêm CSS, tìm selector tương tự trong stylesheet hiện có.
- Hạn chế selector quá rộng như `div`, `section`, `button`, `input` nếu có thể ảnh hưởng trang khác.
- Không chỉnh sửa style dùng chung chỉ để sửa một trang nếu có thể giới hạn selector theo component hoặc trang.
- Sau khi sửa CSS chung, kiểm tra các trang đang sử dụng style đó, đặc biệt là trang chủ, danh sách sản phẩm, chi tiết sản phẩm, công thức, giỏ hàng và trang quản trị.

## 5. Quy chuẩn JavaScript

### 5.1. Nguyên tắc chung

- Sử dụng JavaScript thuần theo chuẩn ES6+ phù hợp với cấu trúc hiện tại; không tự ý chuyển sang React, Vue, TypeScript hoặc framework khác nếu chưa được nhóm thống nhất.
- Tổ chức code theo module hoặc chức năng; không dồn toàn bộ logic vào một file hoặc viết script dài trực tiếp trong HTML/PHP.
- Ưu tiên `const`; dùng `let` khi cần gán lại; hạn chế `var`.
- Đặt tên biến và hàm thể hiện đúng mục đích; thống nhất `camelCase` cho biến và hàm.
- Tách phần đọc dữ liệu, xử lý nghiệp vụ, cập nhật giao diện và thông báo khi hợp lý.
- Tránh lặp code; tái sử dụng hàm tiện ích đã có.
- Không tạo biến hoặc hàm global nếu không cần thiết. Nếu dự án đang dùng IIFE hoặc namespace để đóng gói module, tiếp tục theo cách đó.
- Không thêm thư viện ngoài chỉ để xử lý tác vụ nhỏ nếu JavaScript hiện có đáp ứng được.

### 5.2. DOM và sự kiện

- Chỉ truy vấn và thao tác với DOM sau khi DOM đã sẵn sàng hoặc theo cơ chế khởi tạo hiện có.
- Kiểm tra phần tử tồn tại trước khi thao tác, đặc biệt khi một file JS có thể được dùng ở nhiều trang.
- Ưu tiên `addEventListener`; tránh gắn sự kiện inline như `onclick` trong HTML.
- Không đăng ký listener lặp lại mỗi lần render nếu không có cơ chế kiểm soát.
- Khi render dữ liệu động, không nối trực tiếp nội dung người dùng vào `innerHTML`. Ưu tiên `textContent`, `createElement` hoặc hàm escape phù hợp.
- Với nội dung HTML cần render động, phải kiểm soát nguồn dữ liệu và xử lý nguy cơ XSS.

### 5.3. Dữ liệu và xử lý bất đồng bộ

- Dữ liệu từ URL, form, localStorage, API hoặc server đều phải được xem là dữ liệu chưa tin cậy và cần kiểm tra.
- Dùng `URLSearchParams` để đọc query string; không tự tách chuỗi URL bằng các thao tác dễ sai.
- Dùng `try...catch` khi đọc/ghi JSON, localStorage hoặc gọi API có khả năng lỗi.
- Với `fetch`, cần kiểm tra `response.ok`, xử lý lỗi mạng và trường hợp response không đúng định dạng mong đợi.
- Có trạng thái loading và thông báo lỗi phù hợp cho thao tác bất đồng bộ.
- Không giả lập thành công khi API hoặc giao dịch chưa trả kết quả xác nhận.

### 5.4. Lưu trữ phía trình duyệt

- Chỉ lưu dữ liệu cần thiết; không lưu mật khẩu, token nhạy cảm hoặc thông tin thanh toán bí mật trong localStorage.
- Không tự ý đổi tên key localStorage đang được các trang dùng chung.
- Khi thay đổi cấu trúc dữ liệu lưu trữ, cần có xử lý tương thích dữ liệu cũ hoặc thông báo cách làm sạch dữ liệu thử nghiệm.
- Không xem localStorage là nguồn dữ liệu có thẩm quyền cho giá, tồn kho, quyền Admin hoặc trạng thái thanh toán.
- Nếu dữ liệu đã được chuyển sang Backend/Database, các trang cần lấy dữ liệu theo luồng thống nhất thay vì tự duy trì bản sao không đồng bộ.

## 6. Quy chuẩn nghiệp vụ đặc thù BakeMate

### 6.1. Recipe-to-Cart

Đây là luồng nghiệp vụ trọng tâm và không được làm sai lệch khi chỉnh sửa.

Quy trình tổng quát:

- Người dùng chọn công thức.
- Hệ thống hiển thị số phần gốc, nguyên liệu, định lượng và đơn vị đo.
- Người dùng thay đổi số phần cần làm.
- Hệ thống tính lại định lượng theo công thức:

  `Định lượng mới = Định lượng gốc × Số phần mới / Số phần gốc`

- Hệ thống đối chiếu định lượng mới với quy cách đóng gói của sản phẩm đang kinh doanh.
- Số gói cần mua được tính theo nguyên tắc làm tròn lên:

  `Số gói cần mua = Math.ceil(Định lượng cần dùng / Lượng trong một gói)`

- Hiển thị rõ lượng cần dùng, quy cách, số gói cần mua, lượng dư dự kiến (nếu xác định được) và chi phí.
- Người dùng được chọn hoặc bỏ chọn các sản phẩm, dụng cụ theo đúng quy tắc nghiệp vụ.
- Chỉ những mặt hàng được chọn và hợp lệ mới được thêm vào giỏ.

Yêu cầu cần tuân thủ:

- Không sửa định lượng gốc của công thức chỉ vì người dùng thay đổi số phần trên giao diện.
- Không cộng, trừ hoặc quy đổi các đơn vị không tương thích nếu chưa có quy tắc chuyển đổi rõ ràng.
- Không tự chọn sản phẩm thay thế khi không tìm thấy liên kết phù hợp.
- Không đưa dụng cụ đã bỏ chọn vào giỏ.
- Không làm mất thông tin nguồn gốc combo/công thức khi chuyển sang giỏ hàng.
- Kết quả tính toán phải được kiểm tra với dữ liệu mẫu có kết quả mong đợi.

### 6.2. Giỏ hàng

- Giỏ hàng phải thể hiện đúng tên, ảnh, quy cách, đơn giá, số lượng và thành tiền.
- Khi thay đổi số lượng, phải kiểm tra số lượng hợp lệ và tồn kho theo dữ liệu có thẩm quyền.
- Tổng tiền phải được tính lại từ dữ liệu giỏ hàng; không lấy con số hiển thị trên giao diện làm nguồn xác nhận.
- Khi xóa sản phẩm hoặc xóa nhóm combo, cần cập nhật danh sách, tổng tiền và badge giỏ hàng.
- Nếu giỏ hàng có hàng mua lẻ và sản phẩm từ nhiều công thức, phải giữ được sự phân biệt nhóm theo cấu trúc dữ liệu hiện tại.
- Khi giỏ hàng rỗng, hiển thị empty state và đường dẫn quay lại mua sắm.

### 6.3. Đặt hàng và thanh toán

- Kiểm tra dữ liệu nhận hàng ở cả Frontend và Backend.
- Giá, số lượng, khuyến mãi, phí vận chuyển và tổng thanh toán phải được tính hoặc đối chiếu lại ở phía máy chủ trước khi tạo đơn.
- Không tin tưởng giá hoặc tổng tiền do trình duyệt gửi lên.
- Không thông báo thanh toán thành công chỉ dựa trên việc người dùng quay lại trang thành công.
- Với cổng thanh toán, chỉ cập nhật trạng thái giao dịch sau khi Backend xác minh phản hồi hoặc chữ ký theo tài liệu nhà cung cấp.
- Xử lý rõ các trạng thái chờ thanh toán, thành công, thất bại, hết hạn hoặc bị hủy.
- Không để người dùng gửi lặp thao tác tạo đơn dẫn đến đơn hàng trùng ngoài ý muốn; cần kiểm tra/đối soát theo cơ chế hiện có.

## 7. Quy chuẩn PHP và Backend

### 7.1. Kiến trúc và phân lớp

- Tôn trọng kiến trúc PHP và cấu trúc thư mục hiện có của dự án.
- Controller tiếp nhận request, kiểm tra dữ liệu đầu vào và điều phối xử lý; không viết truy vấn SQL phức tạp hoặc toàn bộ giao diện trong controller.
- Model chịu trách nhiệm truy xuất và thao tác dữ liệu theo cấu trúc dự án.
- View tập trung hiển thị; hạn chế nhúng nghiệp vụ vào file giao diện.
- Logic dùng chung nên đặt ở lớp/helper phù hợp, không sao chép giữa nhiều controller.
- Không tự tạo router, kết nối Database hoặc cơ chế xác thực thứ hai nếu dự án đã có thành phần tương ứng.

### 7.2. Request, response và validation

- Kiểm tra method, tham số, kiểu dữ liệu, giá trị bắt buộc và quyền truy cập trước khi xử lý.
- Chuẩn hóa response theo quy ước hiện có của dự án; không để mỗi endpoint trả một cấu trúc tùy ý.
- Dùng HTTP status code phù hợp.
- Thông báo cho người dùng không được làm lộ đường dẫn máy chủ, câu SQL, stack trace hoặc thông tin cấu hình.
- Validate phía máy chủ là bắt buộc, kể cả khi Frontend đã validate.

### 7.3. Database

- Sử dụng cơ chế kết nối Database dùng chung hiện tại; không tạo kết nối rời rạc trong từng file.
- Dùng prepared statements/parameter binding khi truy vấn có dữ liệu đầu vào.
- Không nối chuỗi trực tiếp dữ liệu người dùng vào SQL.
- Các thao tác nhiều bước có liên quan đến nhau cần cân nhắc transaction để tránh dữ liệu cập nhật dở dang.
- Không tự ý đổi tên bảng, cột, khóa chính/ngoại hoặc kiểu dữ liệu đang được nhiều phần mã nguồn sử dụng.
- Khi thay đổi schema, phải cập nhật tài liệu SQL/migration/seed liên quan và kiểm tra các chức năng phụ thuộc.
- Dữ liệu mẫu phải nhất quán giữa sản phẩm, quy cách, công thức, nguyên liệu liên kết và tồn kho.

### 7.4. Xác thực và phân quyền

- Kiểm tra quyền ở Backend cho mọi chức năng quản trị; ẩn nút trên giao diện không được xem là biện pháp phân quyền.
- Không cho phép người dùng truy cập hoặc sửa dữ liệu của tài khoản khác.
- Không lưu mật khẩu dạng văn bản thuần; sử dụng cơ chế hash an toàn phù hợp với PHP và cấu trúc hiện tại.
- Session/cookie cần được xử lý theo cấu hình bảo mật hiện có.
- Những thao tác thay đổi dữ liệu quan trọng cần kiểm tra CSRF theo cơ chế dự án đang áp dụng.

## 8. Bảo mật và cấu hình tích hợp

- Không commit `.env`, mật khẩu Database, API key, token, secret, private key hoặc thông tin xác thực thật.
- Cập nhật `.env.example` bằng tên biến và giá trị mẫu không nhạy cảm khi thêm cấu hình mới.
- Không hard-code thông tin bí mật trong JavaScript chạy trên trình duyệt.
- API key dùng ở phía máy chủ phải được đọc từ biến môi trường hoặc cấu hình an toàn.
- Escape dữ liệu khi hiển thị HTML; kiểm tra upload file về loại, kích thước và tên file.
- Không tắt xác thực chữ ký webhook, kiểm tra quyền hoặc validation chỉ để làm cho demo chạy được.
- Với SePay, VietQR, VNPay hoặc dịch vụ bên thứ ba, cần kiểm tra tài liệu tích hợp, môi trường sandbox và quy trình xác minh kết quả trước khi sửa.
- Log không được ghi mật khẩu, token, thông tin thẻ hoặc dữ liệu cá nhân nhạy cảm.
- Không dùng dữ liệu cá nhân thật trong kiểm thử nếu chưa được cho phép.

## 9. Quy ước tổ chức mã nguồn và đặt tên

- Tên file/thư mục nên dùng chữ thường, dấu gạch ngang hoặc tuân theo quy ước hiện có của thư mục đó.
- JavaScript dùng `camelCase` cho biến/hàm; chỉ dùng `PascalCase` khi quy ước hiện có yêu cầu.
- CSS dùng tên class mô tả vai trò; ưu tiên BEM cho component phức tạp.
- PHP giữ chuẩn đặt tên đang được áp dụng trong codebase; không trộn nhiều kiểu đặt tên trong cùng module.
- Hằng số cấu hình dùng tên dễ nhận biết và không chứa giá trị bí mật.
- Một file nên có trách nhiệm chính rõ ràng; tránh biến file tiện ích thành nơi chứa mọi logic.
- Không tạo file trùng chức năng hoặc bản sao có hậu tố `final`, `new`, `final2` nếu không có lý do cần thiết.
- Xóa code chết, `console.log`, debug dump và comment lỗi thời trước khi hoàn tất thay đổi.

## 10. Quy trình Git và phối hợp nhóm

### 10.1. Trước khi sửa code

- Cập nhật thay đổi mới nhất từ nhánh làm việc theo quy trình nhóm.
- Kiểm tra `git status` để không ghi đè thay đổi chưa commit của người khác.
- Đọc `REQUIREMENTS.md`, `AGENTS.md` và tài liệu liên quan trong `docs/`.
- Xác định file, chức năng và các trang có thể bị ảnh hưởng.
- Nếu thay đổi ảnh hưởng kiến trúc, Database, API, giao diện dùng chung hoặc nghiệp vụ cốt lõi, cần trao đổi trước.

### 10.2. Trong khi sửa code

- Chỉ sửa những file cần thiết cho nhiệm vụ.
- Không format hoặc viết lại hàng loạt file không liên quan.
- Không xóa code của thành viên khác khi chưa xác định được mục đích.
- Không commit file môi trường, file log cá nhân, cache hoặc dữ liệu phát sinh không cần thiết.
- Chia thay đổi thành commit nhỏ, có nội dung rõ ràng.

### 10.3. Quy ước commit

Dùng tiền tố mô tả loại thay đổi:

| Tiền tố | Mục đích |
|---|---|
| `feat:` | Thêm chức năng |
| `fix:` | Sửa lỗi |
| `ui:` | Điều chỉnh giao diện |
| `refactor:` | Tái cấu trúc nhưng không đổi hành vi |
| `docs:` | Cập nhật tài liệu |
| `style:` | Chỉnh format/định dạng code, không đổi logic |
| `test:` | Thêm hoặc cập nhật kiểm thử |
| `chore:` | Công việc cấu hình/bảo trì |

Ví dụ:

```text
feat: add recipe serving calculator
fix: prevent cart quantity exceeding stock
ui: improve checkout layout on mobile
docs: update development conventions
```

### 10.4. Trước khi push/merge

- Kiểm tra `git diff` và `git status`.
- Chạy các kiểm tra phù hợp với phần đã sửa.
- Không push khi còn lỗi cú pháp hoặc chức năng chính bị hỏng.
- Nêu rõ file đã sửa, mục đích, cách kiểm thử và giới hạn còn tồn tại trong nội dung bàn giao/PR.

## 11. Kiểm thử và nghiệm thu

### 11.1. Kiểm thử giao diện

- Kiểm tra desktop, tablet và mobile theo các mốc tham chiếu.
- Không để tràn ngang, vỡ layout, che nút hoặc chữ khó đọc.
- Header, footer, navigation và badge phải hiển thị đúng.
- Kiểm tra trạng thái rỗng, lỗi, loading và dữ liệu dài.

### 11.2. Kiểm thử chức năng

- Thao tác đúng với dữ liệu hợp lệ.
- Có xử lý dữ liệu rỗng, thiếu, sai định dạng và giá trị biên.
- Không tạo dữ liệu trùng khi thao tác lặp.
- Dữ liệu sau thao tác được cập nhật nhất quán giữa các trang.

### 11.3. Các luồng BakeMate cần ưu tiên

- Tìm kiếm, lọc và sắp xếp sản phẩm.
- Mở chi tiết sản phẩm và chọn quy cách.
- Mở chi tiết công thức, thay đổi số phần và kiểm tra định lượng.
- Tính số gói theo quy cách đóng gói.
- Chọn/bỏ chọn nguyên liệu, dụng cụ và thêm vào giỏ.
- Kết hợp sản phẩm mua lẻ với combo công thức.
- Tăng/giảm/xóa sản phẩm và kiểm tra tổng tiền.
- Áp dụng mã giảm giá.
- Đặt hàng với thông tin hợp lệ/không hợp lệ.
- Kiểm tra phân quyền Admin và quyền truy cập dữ liệu.
- Kiểm tra trạng thái thanh toán theo phản hồi đã xác minh nếu có tích hợp.

### 11.4. Tiêu chí hoàn thành task

Một thay đổi chỉ được xem là hoàn tất khi:

- Đáp ứng đúng yêu cầu đã thống nhất.
- Không làm hỏng chức năng liên quan đang hoạt động.
- Không phát sinh lỗi console hoặc lỗi PHP nghiêm trọng trong luồng đã kiểm tra.
- Giao diện hiển thị ổn định ở các kích thước phù hợp.
- Dữ liệu được kiểm tra và xử lý an toàn.
- Có mô tả ngắn về phần đã thay đổi và cách kiểm thử.

## 12. Tài liệu tham chiếu và thứ tự ưu tiên

Khi có điểm chưa thống nhất giữa các tài liệu, áp dụng thứ tự sau:

1. Yêu cầu mới nhất đã được cả nhóm xác nhận.
2. Đặc tả chức năng và phi chức năng trong `REQUIREMENTS.md`.
3. Quy chuẩn giao diện/kiến trúc trong `docs/` và các tài liệu kỹ thuật liên quan.
4. Hướng dẫn phối hợp trong `AGENTS.md`.
5. Hành vi thực tế của mã nguồn đang hoạt động, sau khi đã kiểm tra và xác nhận.

Nếu tài liệu cũ khác với trạng thái triển khai mới, không tự ý chọn một phía. Cần xác định phần nào đã được nhóm thống nhất cập nhật và chỉnh tài liệu tương ứng.

---

## 13. Checklist trước khi hoàn thành task

- [ ] Đã đọc yêu cầu và kiểm tra code hiện tại trước khi sửa.
- [ ] Không tự ý đổi kiến trúc hoặc xóa chức năng đang hoạt động.
- [ ] Đã tái sử dụng token/component/hàm có sẵn khi phù hợp.
- [ ] Giao diện đúng màu sắc, font và phong cách BakeMate.
- [ ] Không dùng emoji làm icon giao diện.
- [ ] HTML semantic, CSS có phạm vi, JavaScript không tạo global không cần thiết.
- [ ] Dữ liệu đầu vào được kiểm tra; không đưa secret vào source code.
- [ ] Các phép tính Recipe-to-Cart và tổng tiền đã được đối chiếu.
- [ ] Đã kiểm tra desktop/mobile và các trạng thái lỗi/rỗng.
- [ ] Đã kiểm tra các trang/chức năng liên quan.
- [ ] `git diff` không chứa thay đổi ngoài phạm vi.
- [ ] Đã ghi rõ file thay đổi, kết quả kiểm thử và giới hạn còn lại.
