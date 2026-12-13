# BAKEMATE — REQUIREMENTS

## 1. Tổng quan dự án

BakeMate là website thương mại điện tử chuyên cung cấp nguyên liệu, dụng cụ và phụ kiện làm bánh. Bên cạnh các nghiệp vụ mua sắm trực tuyến, hệ thống cung cấp kho công thức làm bánh và chức năng **Smart Recipe-to-Cart**, hỗ trợ người dùng điều chỉnh khẩu phần, tính toán định lượng nguyên liệu, gợi ý sản phẩm và quy cách đóng gói tương ứng, sau đó lựa chọn sản phẩm để đưa vào giỏ hàng.

Hệ thống còn hỗ trợ các hoạt động quản trị và vận hành thông qua những vai trò Guest, Customer, Staff và Admin. AI Chatbot được tích hợp nhằm hỗ trợ người dùng tra cứu thông tin liên quan đến công thức, nguyên liệu, dụng cụ và sản phẩm.

### 1.1. Mục tiêu hệ thống

- Cung cấp nền tảng mua sắm trực tuyến tập trung các nguyên liệu, dụng cụ và phụ kiện làm bánh.
- Hỗ trợ người dùng tìm kiếm, xem và lựa chọn sản phẩm phù hợp với nhu cầu.
- Kết nối công thức làm bánh với sản phẩm đang kinh doanh thông qua chức năng Smart Recipe-to-Cart.
- Hỗ trợ quản lý giỏ hàng, đặt hàng, thanh toán, khuyến mãi và theo dõi đơn hàng.
- Hỗ trợ Admin quản lý dữ liệu, tài khoản, nội dung và cấu hình hệ thống.
- Hỗ trợ Staff thực hiện các nghiệp vụ vận hành trong phạm vi được phân quyền.
- Đảm bảo tính bảo mật, toàn vẹn dữ liệu và khả năng sử dụng của website trên các thiết bị.

### 1.2. Giá trị cốt lõi

Giá trị khác biệt của BakeMate nằm ở khả năng chuyển nhu cầu thực hiện một công thức làm bánh thành danh sách sản phẩm có thể mua trực tiếp trên website. Người dùng có thể điều chỉnh số khẩu phần, xem định lượng nguyên liệu được quy đổi, tham khảo quy cách đóng gói và chi phí dự kiến, đồng thời bỏ chọn những nguyên liệu hoặc dụng cụ đã có trước khi thêm các sản phẩm cần thiết vào giỏ hàng.

## 2. Phạm vi hệ thống

### 2.1. Trong phạm vi

**A. Chức năng dành cho Guest và Customer**

- Truy cập các trang công khai, xem thông tin website, danh mục, sản phẩm và công thức.
- Tìm kiếm, lọc và sắp xếp sản phẩm.
- Xem chi tiết sản phẩm và đánh giá được công khai.
- Xem danh sách và chi tiết công thức làm bánh.
- Điều chỉnh khẩu phần và xem định lượng nguyên liệu được quy đổi.
- Nhận gợi ý nguyên liệu, dụng cụ, quy cách đóng gói và chi phí dự kiến theo công thức.
- Quản lý giỏ hàng; thêm sản phẩm riêng lẻ hoặc sản phẩm được chọn từ công thức.
- Đăng ký, đăng nhập, khôi phục mật khẩu và quản lý thông tin cá nhân theo quyền.
- Customer thực hiện đặt hàng, thanh toán, áp dụng mã giảm giá, theo dõi đơn hàng, quản lý địa chỉ, danh sách yêu thích và gửi đánh giá.
- Gửi thông tin liên hệ và sử dụng AI Chatbot hỗ trợ làm bánh.

**B. Chức năng dành cho Admin**

- Theo dõi Dashboard quản trị.
- Quản lý sản phẩm, danh mục và công thức.
- Quản lý nguyên liệu, định lượng và liên kết sản phẩm theo công thức.
- Quản lý đơn hàng, tồn kho và lịch sử điều chỉnh.
- Quản lý chương trình khuyến mãi, voucher, nội dung Blog và đánh giá sản phẩm.
- Quản lý thông tin Customer và tài khoản nội bộ.
- Phân quyền, theo dõi nhật ký bảo mật và quản lý yêu cầu liên hệ.
- Cấu hình AI Chatbot.

**C. Chức năng dành cho Staff**

- Theo dõi Dashboard vận hành.
- Tra cứu và xử lý đơn hàng theo quyền được cấp.
- Cập nhật trạng thái đơn hàng trong phạm vi cho phép.
- Kiểm tra thông tin sản phẩm và tồn kho.
- Cập nhật số lượng tồn kho.
- Tiếp nhận, xử lý yêu cầu hỗ trợ Customer và chuyển các trường hợp vượt thẩm quyền đến Admin.

### 2.2. Ngoài phạm vi hoặc chưa mặc định xác nhận hoàn thành

Các chức năng dưới đây chỉ được xem là đã hoàn thành khi có cấu hình và bằng chứng kiểm thử tương ứng trên môi trường triển khai:

- Tích hợp đầu cuối với các dịch vụ bên thứ ba như cổng thanh toán, ngân hàng, SMTP, OAuth, OTP, dịch vụ chống bot và API vận chuyển.
- Xác nhận giao dịch thực tế với nhà cung cấp thanh toán thay vì chỉ kiểm thử mô phỏng hoặc môi trường Sandbox.
- Theo dõi vận chuyển theo thời gian thực nếu nhà cung cấp hoặc khóa API chưa được cấu hình đầy đủ.
- Cá nhân hóa gợi ý sản phẩm/công thức bằng mô hình học máy dựa trên lịch sử hành vi người dùng.
- Ứng dụng di động độc lập.
- Các chức năng nâng cao chưa được đặc tả trong FR01–FR43.

## 3. Tác nhân và quyền sử dụng

### 3.1. Guest — Khách vãng lai

Người truy cập website nhưng chưa đăng nhập hoặc chưa đăng ký tài khoản.

**Quyền hạn chính:**
- Xem trang chủ, trang giới thiệu, liên hệ, danh mục, sản phẩm và công thức công khai.
- Tìm kiếm, lọc và sắp xếp sản phẩm.
- Điều chỉnh khẩu phần và sử dụng chức năng gợi ý nguyên liệu, dụng cụ theo công thức.
- Quản lý giỏ hàng trong phạm vi chức năng cho phép.
- Gửi thông tin liên hệ và sử dụng AI Chatbot.
- Đăng ký tài khoản để trở thành Customer.

**Giới hạn:** Guest không được sử dụng các chức năng yêu cầu xác thực như quản lý thông tin cá nhân, quản lý địa chỉ, đặt hàng, theo dõi lịch sử đơn hàng, lưu danh sách yêu thích hoặc gửi đánh giá sản phẩm.

### 3.2. Customer — Khách hàng

Người đã đăng ký và đăng nhập tài khoản BakeMate.

**Quyền hạn chính:**
- Sử dụng các chức năng công khai dành cho Guest.
- Quản lý hồ sơ cá nhân, mật khẩu và địa chỉ giao hàng.
- Quản lý giỏ hàng và danh sách yêu thích.
- Đặt hàng, thanh toán và áp dụng mã giảm giá.
- Theo dõi đơn hàng và xem thông tin giao dịch thuộc tài khoản của mình.
- Gửi đánh giá sản phẩm, yêu cầu liên hệ và sử dụng AI Chatbot.

### 3.3. Staff — Nhân viên

Người hỗ trợ Admin trong hoạt động vận hành thường ngày.

**Quyền hạn chính:**
- Theo dõi thông tin vận hành theo phạm vi được cấp.
- Tra cứu, xử lý đơn hàng và cập nhật trạng thái theo quy trình.
- Kiểm tra thông tin sản phẩm và số lượng tồn kho.
- Cập nhật số lượng tồn kho.
- Tiếp nhận, xử lý yêu cầu hỗ trợ và phản hồi đánh giá theo quyền được cấp.
- Chuyển yêu cầu vượt thẩm quyền đến Admin.

**Giới hạn:** Staff không có quyền quản trị toàn bộ hệ thống; không được tự ý thay đổi giá bán, quản lý sản phẩm, quản lý tài khoản nội bộ hoặc thiết lập phân quyền thuộc phạm vi Admin.

### 3.4. Admin — Quản trị viên

Người chịu trách nhiệm quản lý và vận hành toàn bộ website.

**Quyền hạn chính:**
- Truy cập Dashboard quản trị.
- Quản lý dữ liệu sản phẩm, danh mục, công thức, đơn hàng, tồn kho, voucher, Blog, đánh giá và thông tin Customer.
- Quản lý tài khoản nội bộ, vai trò và quyền truy cập.
- Theo dõi nhật ký bảo mật và xử lý yêu cầu liên hệ.
- Cấu hình AI Chatbot và các thiết lập vận hành thuộc phạm vi quản trị.

**Quy ước:** Admin là vai trò quản trị cao nhất trong phạm vi hệ thống. Không tách Super Admin thành một tác nhân độc lập trong đặc tả hiện tại.

### 3.5. Hệ thống bên ngoài

Các dịch vụ bên ngoài có thể tương tác với BakeMate để hỗ trợ thanh toán, xác thực, gửi email, chống bot, vận chuyển hoặc xử lý AI. Hệ thống bên ngoài chỉ được xem là tác nhân tích hợp khi có luồng trao đổi dữ liệu tương ứng; kết quả trả về cần được Backend xác minh trước khi cập nhật dữ liệu nghiệp vụ.

## 4. Quy ước mức độ ưu tiên

| Mức ưu tiên | Ý nghĩa |
|---|---|
| **Must Have** | Yêu cầu bắt buộc, có vai trò thiết yếu đối với nghiệp vụ hoặc vận hành hệ thống. |
| **Should Have** | Yêu cầu quan trọng, nên được triển khai nhưng có thể được ưu tiên sau các chức năng cốt lõi. |

## 5. Yêu cầu chức năng (Functional Requirements)

### 5.1. Guest và Customer

| Mã | Tên yêu cầu | Tác nhân | Ưu tiên | Mô tả yêu cầu |
|---|---|---|---|---|
| FR01 | Xem thông tin website | Guest, Customer | Must Have | Hệ thống cho phép truy cập trang chủ, giới thiệu, liên hệ và các nội dung công khai; hiển thị thông tin thương hiệu, danh mục, sản phẩm nổi bật và điều hướng. |
| FR02 | Xem và tìm kiếm sản phẩm | Guest, Customer | Must Have | Người dùng xem danh sách nguyên liệu, dụng cụ, phụ kiện và tìm kiếm sản phẩm theo từ khóa. Hệ thống hiển thị kết quả phù hợp hoặc thông báo khi không có kết quả. |
| FR03 | Lọc và sắp xếp sản phẩm | Guest, Customer | Should Have | Hệ thống cung cấp tiêu chí lọc và sắp xếp để thu hẹp danh sách sản phẩm; cập nhật kết quả theo tiêu chí được chọn. |
| FR04 | Xem chi tiết sản phẩm | Guest, Customer | Must Have | Hiển thị hình ảnh, tên, thương hiệu, mô tả, giá, quy cách đóng gói, tình trạng hàng và đánh giá liên quan của sản phẩm đang được cung cấp. |
| FR05 | Xem công thức làm bánh | Guest, Customer | Must Have | Hiển thị danh sách và nội dung chi tiết công thức, gồm hình ảnh, thời gian thực hiện, khẩu phần tiêu chuẩn, nguyên liệu, dụng cụ và hướng dẫn. |
| FR06 | Điều chỉnh khẩu phần công thức | Guest, Customer | Must Have | Người dùng thay đổi số khẩu phần; hệ thống kiểm tra dữ liệu và quy đổi định lượng từng nguyên liệu theo tỷ lệ giữa khẩu phần mới và khẩu phần tiêu chuẩn. |
| FR07 | Gợi ý nguyên liệu và dụng cụ theo công thức | Guest, Customer | Must Have | Hệ thống đối chiếu công thức và định lượng đã điều chỉnh với sản phẩm đang kinh doanh; xác định quy cách đóng gói, số lượng cần mua và chi phí dự kiến. Người dùng có thể bỏ chọn nguyên liệu hoặc dụng cụ đã có trước khi thêm vào giỏ hàng. |
| FR08 | Đăng ký tài khoản | Guest | Must Have | Guest cung cấp họ tên, email, số điện thoại, mật khẩu và thông tin xác nhận theo biểu mẫu. Hệ thống kiểm tra dữ liệu, kiểm tra tài khoản trùng và tạo tài khoản Customer khi hợp lệ. |
| FR09 | Đăng nhập và đăng xuất | Customer, Staff, Admin | Must Have | Hệ thống xác thực thông tin đăng nhập, xác định vai trò và chuyển người dùng đến khu vực phù hợp; từ chối thông tin sai hoặc tài khoản không có quyền truy cập. |
| FR10 | Khôi phục mật khẩu | Customer, Staff, Admin | Should Have | Người dùng yêu cầu khôi phục mật khẩu; hệ thống xác minh thông tin theo quy trình được hỗ trợ và cho phép thiết lập mật khẩu mới khi đáp ứng điều kiện. |
| FR11 | Quản lý thông tin cá nhân và mật khẩu | Customer | Must Have | Customer xem, cập nhật thông tin cá nhân và thay đổi mật khẩu. Hệ thống kiểm tra dữ liệu trước khi lưu và xác minh thông tin hiện tại khi đổi mật khẩu. |
| FR12 | Quản lý địa chỉ giao hàng | Customer | Should Have | Customer thêm, chỉnh sửa và xóa địa chỉ giao hàng trong tài khoản. Hệ thống kiểm tra các trường bắt buộc và lưu địa chỉ để sử dụng khi đặt hàng. |
| FR13 | Quản lý giỏ hàng | Guest, Customer | Must Have | Người dùng thêm sản phẩm riêng lẻ hoặc sản phẩm đã chọn từ công thức vào giỏ hàng, thay đổi số lượng và xóa sản phẩm. Hệ thống kiểm tra tình trạng hàng và cập nhật giá trị tạm tính. |
| FR14 | Quản lý danh sách yêu thích | Customer | Should Have | Customer thêm sản phẩm vào danh sách yêu thích, xem lại và xóa sản phẩm. Danh sách được lưu theo tài khoản đã đăng nhập. |
| FR15 | Đặt hàng và thanh toán | Customer, Cổng thanh toán | Must Have | Customer kiểm tra giỏ hàng, nhập thông tin người nhận, địa chỉ và phương thức thanh toán. Hệ thống kiểm tra giá, tồn kho, số lượng, khuyến mãi và chi phí phát sinh; tiếp nhận và xác minh kết quả thanh toán trực tuyến nếu phương thức này được tích hợp. |
| FR16 | Áp dụng mã giảm giá và tính phí vận chuyển | Customer | Must Have | Hệ thống kiểm tra thời hạn, điều kiện và mức giảm của voucher; đồng thời tính phí vận chuyển dựa trên thông tin giao hàng và quy tắc được cấu hình. |
| FR17 | Theo dõi đơn hàng | Customer | Must Have | Customer xem danh sách và chi tiết đơn hàng thuộc tài khoản của mình, gồm sản phẩm, số lượng, tổng giá trị, địa chỉ nhận hàng và trạng thái xử lý. |
| FR18 | Đánh giá sản phẩm | Customer, Guest | Should Have | Customer gửi đánh giá bằng mức điểm và nội dung nhận xét. Hệ thống kiểm tra và ghi nhận đánh giá; Guest chỉ xem các đánh giá được công khai. |
| FR19 | Gửi thông tin liên hệ | Guest, Customer | Should Have | Người dùng gửi câu hỏi, phản hồi hoặc yêu cầu hỗ trợ qua biểu mẫu liên hệ. Hệ thống kiểm tra thông tin người gửi, chủ đề và nội dung, lưu thông điệp và thông báo kết quả. |
| FR20 | Sử dụng AI Chatbot tư vấn làm bánh | Guest, Customer, Hệ thống AI | Should Have | Người dùng nhập câu hỏi liên quan đến công thức, nguyên liệu, dụng cụ và sản phẩm. Hệ thống xử lý dựa trên dữ liệu kiến thức nội bộ và chế độ chatbot do Admin cấu hình, sau đó hiển thị phản hồi. |
| FR21 | Quản lý hồ sơ cá nhân và mật khẩu | Staff, Admin | Must Have | Staff và Admin xem, cập nhật thông tin cá nhân và thay đổi mật khẩu tài khoản nội bộ. Hệ thống kiểm tra dữ liệu, xác minh thông tin cần thiết và lưu thay đổi hợp lệ. |

### 5.2. Admin

| Mã | Tên yêu cầu | Tác nhân | Ưu tiên | Mô tả yêu cầu |
|---|---|---|---|---|
| FR22 | Theo dõi Dashboard quản trị | Admin | Must Have | Admin theo dõi tình hình website qua các chỉ số về doanh thu, đơn hàng, sản phẩm, khách hàng và thông tin vận hành; dữ liệu được tổng hợp và trình bày bằng số liệu hoặc biểu đồ. |
| FR23 | Quản lý sản phẩm | Admin | Must Have | Admin thêm, xem, chỉnh sửa, xóa hoặc ẩn sản phẩm; quản lý tên, hình ảnh, mô tả, thương hiệu, giá, quy cách đóng gói và trạng thái kinh doanh. |
| FR24 | Quản lý danh mục sản phẩm | Admin | Must Have | Admin thêm, chỉnh sửa và xóa danh mục thuộc các nhóm nguyên liệu, dụng cụ và phụ kiện làm bánh theo điều kiện dữ liệu liên quan. |
| FR25 | Quản lý công thức làm bánh | Admin | Must Have | Admin thêm, chỉnh sửa và xóa công thức; quản lý tên bánh, hình ảnh, thời gian thực hiện, khẩu phần tiêu chuẩn, nguyên liệu, dụng cụ và hướng dẫn. |
| FR26 | Quản lý nguyên liệu và liên kết sản phẩm theo công thức | Admin | Must Have | Admin thiết lập định lượng nguyên liệu và liên kết nguyên liệu, dụng cụ trong công thức với sản phẩm đang kinh doanh. Dữ liệu được sử dụng trong chức năng Smart Recipe-to-Cart. |
| FR27 | Quản lý đơn hàng | Admin | Must Have | Admin xem danh sách, tra cứu thông tin khách hàng, sản phẩm, số lượng, giá trị, phương thức thanh toán và trạng thái; xác nhận hoặc cập nhật đơn hàng theo quy trình nghiệp vụ. |
| FR28 | Quản lý tồn kho và lịch sử điều chỉnh | Admin | Must Have | Admin theo dõi số lượng tồn kho, tình trạng sản phẩm và biến động tồn kho; hệ thống ghi nhận các thay đổi hợp lệ. |
| FR29 | Quản lý khuyến mãi và voucher | Admin | Must Have | Admin tạo mới, chỉnh sửa và cập nhật chương trình khuyến mãi, mã voucher, mức giảm, điều kiện áp dụng, thời hạn và giới hạn sử dụng. |
| FR30 | Quản lý nội dung Blog | Admin | Should Have | Admin tạo, chỉnh sửa, cập nhật và xóa bài viết Blog; quản lý tiêu đề, nội dung, hình ảnh và trạng thái hiển thị. |
| FR31 | Quản lý đánh giá sản phẩm | Admin | Should Have | Admin xem danh sách đánh giá, kiểm tra nội dung và quản lý hoặc điều chỉnh trạng thái hiển thị theo quyền được cấp. |
| FR32 | Quản lý thông tin khách hàng | Admin | Must Have | Admin tra cứu danh sách Customer, xem thông tin tài khoản và thêm, chỉnh sửa hoặc xóa thông tin khi đáp ứng điều kiện nghiệp vụ. |
| FR33 | Quản lý tài khoản nội bộ và phân quyền | Admin | Must Have | Admin tạo, xem, chỉnh sửa và xóa tài khoản nội bộ gồm Admin và Staff; thiết lập vai trò, trạng thái tài khoản và phạm vi quyền truy cập. |
| FR34 | Theo dõi nhật ký bảo mật | Admin | Should Have | Admin xem các sự kiện liên quan đến tài khoản, đăng nhập và phân quyền; thông tin gồm thời gian, tài khoản liên quan và nội dung sự kiện, hỗ trợ tìm kiếm hoặc lọc khi có chức năng. |
| FR35 | Quản lý cấu hình AI Chatbot | Admin, Hệ thống AI | Should Have | Admin thiết lập mô hình và cấu hình chatbot, cập nhật thông tin hỗ trợ về khuyến mãi và giao hàng, đồng thời kiểm tra thử nội dung phản hồi. Ở chế độ Tự động, hệ thống ưu tiên Hugging Face và chuyển sang Gemini 3.5 Flash khi dịch vụ gặp lỗi hoặc hết hạn mức. |
| FR36 | Quản lý yêu cầu liên hệ | Admin | Should Have | Admin xem, tra cứu và theo dõi yêu cầu liên hệ do Guest hoặc Customer gửi; kiểm tra nội dung, thông tin người gửi và trạng thái xử lý để cập nhật hoặc tiếp nhận giải quyết. |

### 5.3. Staff

| Mã | Tên yêu cầu | Tác nhân | Ưu tiên | Mô tả yêu cầu |
|---|---|---|---|---|
| FR37 | Theo dõi Dashboard vận hành | Staff | Should Have | Staff theo dõi đơn hàng cần xử lý, tình trạng đơn hàng, thông tin tồn kho và yêu cầu hỗ trợ khách hàng theo phạm vi công việc và quyền truy cập được cấp. |
| FR38 | Tra cứu và xử lý đơn hàng | Staff | Must Have | Staff xem danh sách đơn hàng được phân công, kiểm tra thông tin khách hàng, sản phẩm, số lượng, địa chỉ và trạng thái; thực hiện thao tác xử lý phù hợp với quyền hạn. |
| FR39 | Cập nhật trạng thái đơn hàng | Staff | Must Have | Staff cập nhật trạng thái đơn hàng theo các bước được hệ thống cho phép. Hệ thống lưu trạng thái mới để Admin và Customer theo dõi, đồng thời từ chối thao tác vượt quyền. |
| FR40 | Kiểm tra thông tin sản phẩm và tồn kho | Staff | Must Have | Staff tra cứu thông tin sản phẩm, quy cách đóng gói và số lượng tồn kho hiện tại để kiểm tra tình trạng hàng hóa và xác định sản phẩm cần bổ sung. |
| FR41 | Cập nhật số lượng tồn kho | Staff | Must Have | Staff nhập số lượng tồn kho mới cho từng sản phẩm. Hệ thống kiểm tra giá trị, chỉ cập nhật dữ liệu hợp lệ và thông báo kết quả; thao tác với một sản phẩm không làm thay đổi tồn kho của sản phẩm khác. |
| FR42 | Tiếp nhận và xử lý yêu cầu hỗ trợ Customer | Staff, Customer | Must Have | Staff xem phiếu liên hệ và đánh giá của Customer, truy cập nội dung chi tiết, nhập phản hồi và cập nhật trạng thái xử lý theo phạm vi được phân công. |
| FR43 | Chuyển yêu cầu vượt thẩm quyền đến Admin | Staff, Admin | Should Have | Khi vấn đề vượt phạm vi xử lý, Staff ghi nhận và chuyển yêu cầu đến Admin. Hệ thống duy trì thông tin yêu cầu và trạng thái xử lý để tránh bỏ sót trong quá trình phối hợp. |

## 6. Yêu cầu phi chức năng (Non-Functional Requirements)

| Mã | Yêu cầu phi chức năng | Ưu tiên | Mô tả yêu cầu |
|---|---|---|---|
| NFR01 | Bảo mật và xác thực người dùng | Must Have | Hệ thống xác thực tài khoản trước khi cho phép truy cập chức năng yêu cầu đăng nhập. Mật khẩu phải được bảo vệ bằng cơ chế mã hóa phù hợp; phiên đăng nhập được quản lý an toàn. Biểu mẫu đăng ký, đăng nhập và khôi phục mật khẩu cần có cơ chế xác minh nhằm hạn chế truy cập tự động và hành vi bất thường. |
| NFR02 | Phân quyền truy cập | Must Have | Hệ thống áp dụng phân quyền theo vai trò (RBAC) gồm Guest, Customer, Staff và Admin. Mỗi vai trò chỉ được truy cập chức năng thuộc phạm vi trách nhiệm. Hệ thống từ chối truy cập trái phép, kể cả khi người dùng truy cập trực tiếp bằng URL. |
| NFR03 | Toàn vẹn dữ liệu | Must Have | Hệ thống đảm bảo dữ liệu chính xác và nhất quán trong quá trình thêm, sửa, xóa và truy xuất. Thông tin sản phẩm, giá, tồn kho, công thức, giỏ hàng và đơn hàng phải được kiểm tra trước khi ghi nhận; thao tác không hợp lệ không được làm sai lệch dữ liệu hiện có. |
| NFR04 | Bảo vệ dữ liệu và thông tin nhạy cảm | Must Have | Hệ thống hạn chế truy cập trái phép vào dữ liệu tài khoản, thông tin cá nhân, giao dịch và cấu hình. API Key, mật khẩu kết nối và thông tin xác thực dịch vụ phải được quản lý ở phía máy chủ, không công khai trên giao diện người dùng. |
| NFR05 | An toàn trong xử lý dữ liệu đầu vào | Must Have | Hệ thống kiểm tra tính đầy đủ, định dạng và hợp lệ của dữ liệu trước khi xử lý. Việc xác thực phải được thực hiện ở phía máy chủ đối với nghiệp vụ quan trọng, kết hợp biện pháp hạn chế SQL Injection, Cross-Site Scripting (XSS) và Cross-Site Request Forgery (CSRF). |
| NFR06 | Hiệu năng xử lý | Should Have | Hệ thống tiếp nhận và xử lý các thao tác thông thường như tìm kiếm sản phẩm, xem công thức, cập nhật giỏ hàng và tra cứu đơn hàng trong thời gian hợp lý. Các phép tính định lượng và cập nhật thông tin cần được xử lý kịp thời, không gây gián đoạn trải nghiệm. |
| NFR07 | Tính ổn định và khả năng xử lý lỗi | Must Have | Hệ thống duy trì hoạt động ổn định khi người dùng truy cập và thực hiện nghiệp vụ. Khi xảy ra lỗi truy vấn, lỗi kết nối dịch vụ ngoài hoặc dữ liệu không hợp lệ, hệ thống hiển thị thông báo phù hợp và hạn chế ảnh hưởng đến toàn bộ website. AI Chatbot cần hỗ trợ chuyển đổi phương thức xử lý khi dịch vụ AI bên ngoài không khả dụng. |
| NFR08 | Khả năng sử dụng | Must Have | Giao diện trực quan, điều hướng rõ ràng và thống nhất giữa các trang. Tên sản phẩm, giá, quy cách đóng gói, định lượng nguyên liệu và trạng thái đơn hàng cần dễ nhận biết; thao tác mua sắm và quản lý được tổ chức hợp lý để hạn chế nhầm lẫn. |
| NFR09 | Khả năng tương thích và đáp ứng thiết bị | Must Have | Website hiển thị phù hợp trên các kích thước màn hình, đặc biệt là máy tính và điện thoại. Bố cục, hình ảnh, bảng dữ liệu, biểu mẫu và thành phần tương tác cần hạn chế tràn nội dung, chồng lấn hoặc gây khó khăn khi thao tác. |
| NFR10 | Khả năng bảo trì và mở rộng | Should Have | Mã nguồn được tổ chức rõ ràng, phân tách thành phần xử lý nghiệp vụ và dữ liệu để thuận tiện kiểm tra, sửa lỗi và cập nhật. Cấu trúc cần tạo điều kiện bổ sung sản phẩm, công thức, nghiệp vụ quản lý hoặc dịch vụ mới. |
| NFR11 | Khả năng tích hợp dịch vụ bên ngoài | Must Have | Hệ thống hỗ trợ kết nối và trao đổi dữ liệu với dịch vụ thanh toán, gửi email, xác thực và AI. Quá trình tích hợp phải kiểm tra dữ liệu phản hồi, xử lý lỗi kết nối và bảo vệ thông tin xác thực. Khi dịch vụ không khả dụng, hệ thống cần thông báo hoặc sử dụng phương án thay thế phù hợp. |
| NFR12 | Tính chính xác trong xử lý nghiệp vụ | Must Have | Các phép tính định lượng, số lượng sản phẩm cần mua, giá trị giỏ hàng, mức giảm giá và phí vận chuyển phải tuân theo quy tắc nghiệp vụ. Với thanh toán, hệ thống xác minh kết quả giao dịch trước khi cập nhật trạng thái, không ghi nhận thành công dựa trên dữ liệu chưa được kiểm chứng. |

## 7. Quy tắc nghiệp vụ trọng yếu

### 7.1. Quy đổi khẩu phần

Định lượng nguyên liệu sau khi điều chỉnh được xác định theo công thức:

`Định lượng mới = Định lượng gốc × Số khẩu phần mới / Số khẩu phần tiêu chuẩn`

Số khẩu phần mới phải là giá trị hợp lệ lớn hơn 0. Việc điều chỉnh trên giao diện không làm thay đổi số khẩu phần tiêu chuẩn được lưu trong dữ liệu công thức.

### 7.2. Đề xuất quy cách đóng gói

Hệ thống đối chiếu lượng nguyên liệu cần dùng với quy cách đóng gói của sản phẩm tương ứng. Số gói cần mua được xác định theo nguyên tắc làm tròn lên để đáp ứng lượng nguyên liệu cần thiết. Kết quả đề xuất cần thể hiện được lượng cần dùng, số lượng phải mua và chi phí dự kiến khi có đủ dữ liệu.

### 7.3. Giỏ hàng và tồn kho

- Sản phẩm được thêm từ trang sản phẩm hoặc từ công thức được quản lý trong giỏ hàng theo quy tắc thống nhất.
- Hệ thống kiểm tra tình trạng kinh doanh và tồn kho trước khi xác nhận đơn hàng.
- Số lượng đặt mua không được vượt quá số lượng khả dụng.
- Giá trị giỏ hàng và tổng tiền phải được tính lại khi số lượng, giá hoặc khuyến mãi thay đổi.

### 7.4. Thanh toán

- Trạng thái thanh toán chỉ được cập nhật sau khi hệ thống xác minh kết quả giao dịch theo phương thức tương ứng.
- Giao dịch thất bại hoặc chưa xác minh không được ghi nhận là thanh toán thành công.
- Các thông báo giao dịch từ dịch vụ ngoài cần được kiểm tra tính hợp lệ và tránh ghi nhận lặp.

### 7.5. Phân quyền

- Guest chỉ truy cập các chức năng công khai và chức năng không yêu cầu xác thực.
- Customer chỉ truy cập và chỉnh sửa dữ liệu thuộc tài khoản của mình.
- Staff chỉ thực hiện nghiệp vụ vận hành được cấp quyền; không được quản trị sản phẩm, giá bán, tài khoản nội bộ hoặc phân quyền.
- Admin có quyền quản trị cao nhất trong hệ thống.
- Việc kiểm soát quyền phải được thực hiện ở phía máy chủ, không chỉ ẩn chức năng trên giao diện.

## 8. Giới hạn và giả định

### 8.1. Giới hạn

- Dự án được thực hiện trong khuôn khổ học phần và chịu giới hạn về thời gian, nhân lực và tài nguyên triển khai.
- Các dịch vụ bên thứ ba phụ thuộc vào khả năng truy cập, khóa API, cấu hình và chính sách của nhà cung cấp.
- Mức độ hoàn thiện của tích hợp không được suy ra chỉ từ việc giao diện đã hiển thị hoặc logic mô phỏng đã chạy.
- Dữ liệu tính toán phụ thuộc vào độ chính xác của công thức, đơn vị đo, quy cách đóng gói, giá bán và tồn kho được cấu hình.
- Website phục vụ phạm vi đồ án; không mặc định được xem là hệ thống thương mại đã sẵn sàng vận hành ở quy mô lớn.

### 8.2. Giả định

- Công thức được sử dụng trong Smart Recipe-to-Cart có số khẩu phần tiêu chuẩn và định lượng nguyên liệu hợp lệ.
- Nguyên liệu và dụng cụ trong công thức được liên kết với sản phẩm tương ứng khi có dữ liệu phù hợp.
- Quy cách đóng gói có đơn vị đo, lượng đóng gói và giá bán xác định.
- Admin chịu trách nhiệm quản lý dữ liệu sản phẩm, công thức, giá và các thiết lập quản trị.
- Staff chỉ cập nhật tồn kho và thực hiện các nghiệp vụ vận hành thuộc quyền được cấp.
- Các dịch vụ thanh toán, xác thực, gửi email, chống bot, vận chuyển và AI hoạt động theo cấu hình, quyền truy cập và môi trường thử nghiệm của nhà cung cấp.
- Khi dịch vụ bên ngoài không khả dụng, hệ thống cần xử lý lỗi hoặc sử dụng phương án thay thế đã được thiết kế; không tự giả định giao dịch hoặc yêu cầu đã thành công.

## 9. Quan hệ giữa yêu cầu và kiểm thử

Các yêu cầu chức năng và phi chức năng là căn cứ để xây dựng Use Case, thiết kế hệ thống và lập kịch bản kiểm thử. Khi nghiệm thu, mỗi yêu cầu cần được đối chiếu với kết quả thực tế, thay vì chỉ dựa trên mô tả thiết kế.

Các nhóm cần ưu tiên kiểm thử gồm:

1. **Tài khoản và phân quyền:** đăng ký, đăng nhập, khôi phục mật khẩu, truy cập đúng vai trò và từ chối thao tác vượt quyền.
2. **Smart Recipe-to-Cart:** điều chỉnh khẩu phần, quy đổi định lượng, ghép sản phẩm, tính quy cách đóng gói, bỏ chọn nguyên liệu/dụng cụ và thêm vào giỏ hàng.
3. **Giỏ hàng và đặt hàng:** cập nhật số lượng, kiểm tra tồn kho, tính tổng tiền, voucher, phí vận chuyển và tạo đơn hàng.
4. **Thanh toán và tích hợp:** xác minh kết quả giao dịch, xử lý lỗi dịch vụ ngoài và ngăn ghi nhận giao dịch lặp.
5. **Quản trị và vận hành:** quản lý sản phẩm, công thức, đơn hàng, tồn kho, tài khoản, liên hệ, đánh giá và cấu hình chatbot.
6. **Chất lượng hệ thống:** bảo mật dữ liệu, kiểm tra đầu vào, tính toàn vẹn, khả năng sử dụng, tương thích thiết bị và xử lý lỗi.

## 10. Đối chiếu với báo cáo

| Thành phần | Nội dung cần thống nhất |
|---|---|
| Yêu cầu chức năng | FR01–FR43, giữ nguyên mã và nội dung tương ứng mục 2.4.1.1. |
| Yêu cầu phi chức năng | NFR01–NFR12, giữ nguyên mã và nội dung tương ứng mục 2.4.1.2. |
| Tác nhân | Guest, Customer, Staff, Admin; các dịch vụ ngoài được mô tả là hệ thống tích hợp khi có tương tác. |
| Vai trò quản trị | Admin là vai trò quản trị cao nhất; không tách Super Admin thành actor riêng. |
| Smart Recipe-to-Cart | Bao gồm FR06 và FR07, kết hợp với FR13 để quản lý giỏ hàng. |
| AI Chatbot | Được mô tả tại FR20 (sử dụng) và FR35 (cấu hình). |
| Tồn kho | Staff cập nhật số lượng tồn kho tại FR41; Admin quản lý tồn kho và lịch sử điều chỉnh tại FR28. |
| Hồ sơ cá nhân | Customer tại FR11; Staff và Admin tại FR21. |

**Nguồn chuẩn:** Báo cáo đồ án BakeMate, mục 2.4.1.1 “Xác định các yêu cầu chức năng” và mục 2.4.1.2 “Xác định các yêu cầu phi chức năng”. Khi có khác biệt giữa tài liệu này và báo cáo, cần ưu tiên nội dung đã được nhóm thống nhất trong báo cáo.
