## Requirements
## 1. Mục tiêu dự án
BakeMate là website thương mại điện tử chuyên bán nguyên liệu và dụng cụ làm bánh, kết hợp kho công thức làm bánh với chức năng hỗ trợ khách hàng chuẩn bị danh sách mua sắm theo từng công thức.
## Mục tiêu kinh doanh
- Cung cấp một địa điểm mua sắm trực tuyến tập trung các nguyên liệu và dụng cụ làm bánh.
- Giúp khách hàng, đặc biệt là người mới học làm bánh, xác định các nguyên liệu và dụng cụ cần thiết cho từng công thức.
- Giảm thời gian tìm kiếm từng sản phẩm và hạn chế tình trạng mua thiếu hoặc mua dư nguyên liệu.
- Giúp khách hàng ước tính chi phí nguyên liệu và dụng cụ trước khi đặt hàng.
- Tạo sự khác biệt thông qua quy trình chuyển đổi từ công thức làm bánh thành giỏ hàng mua sắm.
## Giá trị mang lại cho khách hàng
- Dễ lựa chọn: Công thức được trình bày kèm nguyên liệu, định lượng và dụng cụ cần thiết.
- Dễ tính toán: Khách hàng có thể điều chỉnh số phần bánh và xem định lượng nguyên liệu được quy đổi tương ứng.
- Dễ mua sắm: Hệ thống đề xuất quy cách đóng gói phù hợp với lượng nguyên liệu cần sử dụng.
- Dễ dự toán: Khách hàng có thể xem giá sản phẩm và tổng tiền dự kiến trước khi đặt hàng.
- Tiết kiệm thời gian: Khách hàng có thể thêm các nguyên liệu và dụng cụ đã chọn vào giỏ hàng từ trang công thức.
## 2. Phạm vi
### **Trong phạm vi**

**A. Chức năng dành cho khách hàng**

- Hiển thị trang chủ, sản phẩm nổi bật, công thức nổi bật và chương trình khuyến mãi.
- Hiển thị danh mục nguyên liệu và dụng cụ làm bánh.
- Tìm kiếm, lọc và sắp xếp sản phẩm.
- Xem chi tiết sản phẩm, giá bán, quy cách đóng gói và tình trạng tồn kho.
- Xem danh sách và chi tiết công thức làm bánh.
- Điều chỉnh số phần bánh cần làm.
- Tự động quy đổi định lượng nguyên liệu theo số phần bánh.
- Đề xuất quy cách đóng gói phù hợp với lượng nguyên liệu cần mua.
- Hiển thị các dụng cụ được đề xuất và cho phép khách hàng chọn hoặc bỏ chọn.
- Thêm nguyên liệu và dụng cụ đã chọn vào giỏ hàng từ công thức.
- Xem giỏ hàng, thay đổi số lượng và xóa sản phẩm.
- Nhập thông tin nhận hàng, xem tổng tiền và đặt hàng.
- Hỗ trợ phương thức thanh toán khi nhận hàng (COD).

**B. Chức năng quản trị**

- Thêm, sửa, ẩn hoặc xóa sản phẩm theo quy tắc quản lý dữ liệu.
- Quản lý danh mục sản phẩm.
- Quản lý quy cách đóng gói, giá bán và số lượng tồn kho.
- Thêm, sửa và quản lý công thức làm bánh.
- Thiết lập mối liên hệ giữa công thức, nguyên liệu, sản phẩm và dụng cụ.
- Quản lý đơn hàng và cập nhật trạng thái xử lý.
- Quản lý thông tin tài khoản và phân quyền quản trị.

### **Ngoài phạm vi**

- Tích hợp API vận chuyển để tính phí và theo dõi giao hàng theo thời gian thực.
- Tích hợp cổng thanh toán trực tuyến hoặc QR ngân hàng động thông qua nhà cung cấp bên thứ ba.
- Hệ thống tích điểm thành viên và đổi thưởng.
- Gợi ý sản phẩm cá nhân hóa bằng trí tuệ nhân tạo.
- Chatbot AI tư vấn làm bánh.
- Hệ thống đề xuất công thức dựa trên lịch sử mua hàng và hành vi người dùng.
- Lưu danh sách nguyên liệu sẵn có tại nhà giữa nhiều phiên đăng nhập.
- Tự động tối ưu giỏ hàng theo nhiều tiêu chí như giá thấp nhất, lượng nguyên liệu dư ít nhất và số gói cần mua ít nhất.
- Ứng dụng di động độc lập.

Các chức năng ngoài phạm vi có thể được xem xét sau khi nhóm hoàn thành và kiểm thử luồng nghiệp vụ cốt lõi.

## **3. Người dùng**

### **3.1. Khách vãng lai (Guest)**

**Mô tả:** Người truy cập website chưa đăng nhập.

**Quyền hạn:**

- Xem trang chủ, danh mục và chi tiết sản phẩm.
- Tìm kiếm, lọc và sắp xếp sản phẩm.
- Xem danh sách và chi tiết công thức.
- Điều chỉnh số phần bánh và xem định lượng được quy đổi.
- Xem quy cách đóng gói, dụng cụ đề xuất và chi phí dự kiến.
- Thêm sản phẩm vào giỏ hàng và tiến hành đặt hàng theo quy trình hỗ trợ khách chưa đăng nhập.

### **3.2. Khách hàng (Customer)**

**Mô tả:** Người mua hàng có tài khoản trên BakeMate.

**Quyền hạn:**

- Thực hiện các thao tác của khách vãng lai.
- Đăng ký, đăng nhập và cập nhật thông tin cá nhân.
- Đặt hàng và xem thông tin đơn hàng của chính mình.
- Theo dõi trạng thái xử lý đơn hàng.
- Xem lịch sử mua hàng.
- Không được truy cập khu vực quản trị hoặc thay đổi dữ liệu của khách hàng khác.

### **3.3. Quản trị viên (Admin)**

**Mô tả:** Người chịu trách nhiệm quản lý và vận hành website.

**Quyền hạn:**

- Quản lý sản phẩm, danh mục, giá bán, quy cách đóng gói và tồn kho.
- Quản lý công thức, định lượng nguyên liệu và dụng cụ đề xuất.
- Quản lý đơn hàng và cập nhật trạng thái xử lý.
- Quản lý tài khoản và quyền truy cập theo phạm vi được cấp.
- Xem dữ liệu phục vụ vận hành website.
- Không để người dùng thông thường truy cập các chức năng quản trị.

## **4. Yêu cầu chức năng**

### **4.1. Quy ước mức độ ưu tiên**

- **Must:** Bắt buộc đối với phiên bản đầu tiên.
- **Should:** Nên có nếu nguồn lực và thời gian cho phép.
- **Could:** Chức năng nâng cao, có thể phát triển sau.

### **4.2. Danh sách yêu cầu chức năng**

#### **F01. Trang chủ**

- **Mô tả:** Hiển thị banner, danh mục sản phẩm, công thức nổi bật, sản phẩm nổi bật và thông tin khuyến mãi nếu có.
- **Người sử dụng:** Guest, Customer.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Trang chủ truy cập được từ menu chính.
  - Các khu vực nội dung được hiển thị rõ ràng.
  - Người dùng có thể mở trang sản phẩm hoặc công thức từ các mục được giới thiệu.

#### **F02. Hiển thị danh mục sản phẩm**

- **Mô tả:** Phân loại sản phẩm thành các nhóm nguyên liệu và dụng cụ làm bánh.
- **Người sử dụng:** Guest, Customer, Admin.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Sản phẩm được gắn với danh mục phù hợp.
  - Người dùng có thể truy cập danh mục để xem các sản phẩm liên quan.
  - Sản phẩm không bị hiển thị sai danh mục do dữ liệu cấu hình.

#### **F03. Tìm kiếm, lọc và sắp xếp sản phẩm**

- **Mô tả:** Cho phép tìm sản phẩm theo tên và lọc theo danh mục, khoảng giá hoặc tình trạng tồn kho; hỗ trợ sắp xếp theo các tiêu chí có sẵn.
- **Người sử dụng:** Guest, Customer.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Từ khóa tìm kiếm trả về sản phẩm phù hợp với dữ liệu đã nhập.
  - Bộ lọc chỉ hiển thị các sản phẩm thỏa mãn điều kiện được chọn.
  - Sắp xếp theo giá hoạt động đúng thứ tự.
  - Trường hợp không có kết quả, website hiển thị thông báo phù hợp.

#### **F04. Chi tiết sản phẩm**

- **Mô tả:** Hiển thị tên, hình ảnh, mô tả, giá bán, quy cách đóng gói và tình trạng tồn kho của sản phẩm.
- **Người sử dụng:** Guest, Customer.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Mỗi sản phẩm có trang chi tiết riêng.
  - Giá và quy cách đóng gói khớp với dữ liệu quản trị.
  - Sản phẩm hết hàng được nhận diện rõ ràng.
  - Người dùng không thể đặt số lượng vượt quá tồn kho khả dụng.

#### **F05. Danh sách công thức làm bánh**

- **Mô tả:** Hiển thị kho công thức và hỗ trợ phân loại theo loại bánh, độ khó hoặc thời gian thực hiện nếu có dữ liệu.
- **Người sử dụng:** Guest, Customer, Admin.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Công thức đã được công khai xuất hiện trong danh sách.
  - Mỗi công thức có tên và thông tin giới thiệu cơ bản.
  - Người dùng có thể mở trang chi tiết của công thức.
  - Công thức chưa công khai không xuất hiện với khách hàng.

#### **F06. Chi tiết công thức**

- **Mô tả:** Hiển thị thông tin công thức, số phần gốc, nguyên liệu và định lượng gốc, hướng dẫn thực hiện và dụng cụ được đề xuất.
- **Người sử dụng:** Guest, Customer, Admin.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Công thức hiển thị đầy đủ các nguyên liệu và định lượng đã cấu hình.
  - Số phần gốc được xác định rõ.
  - Hướng dẫn thực hiện được trình bày theo thứ tự.
  - Các nguyên liệu và dụng cụ có thể liên kết đến sản phẩm tương ứng khi dữ liệu liên kết tồn tại.

#### **F07. Điều chỉnh số phần bánh**

- **Mô tả:** Cho phép khách hàng nhập hoặc tăng giảm số phần bánh cần làm.
- **Người sử dụng:** Guest, Customer.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Người dùng có thể nhập số phần bánh hợp lệ.
  - Khi số phần thay đổi, định lượng nguyên liệu được cập nhật theo số phần mới.
  - Hệ thống từ chối giá trị không hợp lệ như số phần bằng 0, số âm hoặc dữ liệu không phải số.
  - Số phần gốc của công thức không bị thay đổi trong dữ liệu lưu trữ chỉ vì khách hàng điều chỉnh trên giao diện.

#### **F08. Tự động quy đổi định lượng nguyên liệu**

- **Mô tả:** Tính định lượng mới dựa trên định lượng gốc và tỷ lệ thay đổi số phần bánh.  
  Công thức:  
  Định lượng mới = Định lượng gốc × Số phần mới / Số phần gốc
- **Người sử dụng:** Guest, Customer.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Kết quả tính toán đúng với công thức quy đổi.
  - Khi số phần mới bằng số phần gốc, định lượng không thay đổi.
  - Tất cả nguyên liệu có định lượng hợp lệ đều được tính lại.
  - Đơn vị đo được hiển thị nhất quán và không tự ý cộng các đơn vị không tương thích.

#### **F09. Ghép nguyên liệu với quy cách đóng gói**

- **Mô tả:** Ghép lượng nguyên liệu cần dùng với sản phẩm và quy cách đóng gói đang bán, tính số gói tối thiểu cần mua và chi phí dự kiến.
- **Người sử dụng:** Guest, Customer, Admin.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Mỗi nguyên liệu trong công thức được liên kết với sản phẩm tương ứng khi có dữ liệu hợp lệ.
  - Số gói được tính theo nguyên tắc làm tròn lên để đáp ứng lượng cần mua.
  - Ví dụ: công thức cần 350 g bột mì và sản phẩm được bán theo gói 500 g thì hệ thống đề xuất 1 gói.
  - Hệ thống hiển thị số lượng cần dùng, số lượng phải mua và lượng dư dự kiến khi xác định được.
  - Chi phí dự kiến được tính từ giá bán và số gói đề xuất.
  - Nếu không tìm thấy sản phẩm phù hợp hoặc sản phẩm không đủ điều kiện mua, hệ thống thông báo rõ thay vì tự tạo sản phẩm thay thế.

#### **F10. Gợi ý và lựa chọn dụng cụ**

- **Mô tả:** Hiển thị các dụng cụ được đề xuất cho công thức, cho phép khách hàng chọn hoặc bỏ chọn dụng cụ đã có.
- **Người sử dụng:** Guest, Customer, Admin.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Các dụng cụ được cấu hình cho công thức xuất hiện trong danh sách đề xuất.
  - Khách hàng có thể chọn hoặc bỏ chọn từng dụng cụ.
  - Chỉ các dụng cụ được chọn mới được đưa vào danh sách mua hàng từ công thức.
  - Việc bỏ chọn dụng cụ không làm mất nguyên liệu cần thiết của công thức.

#### **F11. Chuyển công thức thành giỏ hàng**

- **Mô tả:** Tạo giỏ hàng từ nguyên liệu và dụng cụ khách hàng đã chọn sau khi quy đổi định lượng và xác định quy cách đóng gói.
- **Người sử dụng:** Guest, Customer.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Khách hàng có thể tạo giỏ hàng từ một công thức.
  - Giỏ hàng chỉ chứa các nguyên liệu và dụng cụ đã chọn.
  - Số lượng sản phẩm phản ánh kết quả tính toán ở F07–F10.
  - Sản phẩm hết hàng hoặc không đủ tồn kho được thông báo và không được thêm vượt quá số lượng khả dụng.
  - Tổng tiền giỏ hàng được cập nhật theo giá và số lượng sản phẩm.
  - Nếu một sản phẩm được thêm nhiều lần, hệ thống xử lý theo quy tắc giỏ hàng đã thống nhất, không tạo ra tổng tiền sai.

#### **F12. Quản lý giỏ hàng**

- **Mô tả:** Cho phép khách hàng xem giỏ hàng, thay đổi số lượng và xóa sản phẩm.
- **Người sử dụng:** Guest, Customer.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Khách hàng xem được tên, số lượng, đơn giá và thành tiền của từng sản phẩm.
  - Khi số lượng thay đổi, thành tiền và tổng tiền được cập nhật.
  - Khách hàng có thể xóa sản phẩm khỏi giỏ hàng.
  - Số lượng không được nhỏ hơn 1 đối với sản phẩm còn trong giỏ hàng.
  - Hệ thống kiểm tra tồn kho trước khi xác nhận đơn hàng.

#### **F13. Đặt hàng và thanh toán khi nhận hàng (COD)**

- **Mô tả:** Thu thập thông tin giao hàng, kiểm tra dữ liệu đơn hàng, hiển thị tổng tiền và tạo đơn hàng với phương thức COD.
- **Người sử dụng:** Guest, Customer, Admin.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Khách hàng phải cung cấp các trường thông tin bắt buộc theo quy định của biểu mẫu.
  - Hệ thống kiểm tra dữ liệu đầu vào trước khi tạo đơn hàng.
  - Tổng tiền được tính từ các khoản tiền hợp lệ của đơn hàng.
  - Đơn hàng được tạo thành công khi thông tin hợp lệ và sản phẩm đáp ứng điều kiện đặt hàng.
  - Sau khi đặt hàng, khách hàng nhận được thông báo xác nhận và mã đơn hàng.
  - Đơn hàng được lưu để quản trị viên xem và xử lý.
  - Hệ thống không tạo đơn hàng thành công nếu dữ liệu không hợp lệ hoặc tồn kho không đáp ứng.

#### **F14. Quản lý sản phẩm và danh mục**

- **Mô tả:** Cung cấp chức năng quản trị để thêm, sửa, ẩn hoặc xóa sản phẩm và quản lý danh mục.
- **Người sử dụng:** Admin.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Chỉ người có quyền quản trị phù hợp mới truy cập được chức năng.
  - Admin có thể thêm sản phẩm với các thông tin bắt buộc.
  - Admin có thể sửa thông tin sản phẩm và gán danh mục.
  - Sản phẩm được cập nhật hiển thị đúng trên giao diện khách hàng.
  - Hệ thống kiểm tra dữ liệu bắt buộc như tên, giá và danh mục trước khi lưu.

#### **F15. Quản lý công thức và định lượng**

- **Mô tả:** Cho phép Admin tạo và cập nhật công thức, số phần gốc, nguyên liệu, định lượng và dụng cụ liên quan.
- **Người sử dụng:** Admin.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Admin có thể tạo và chỉnh sửa công thức.
  - Mỗi công thức có số phần gốc hợp lệ.
  - Nguyên liệu, định lượng và đơn vị đo được lưu đầy đủ.
  - Dữ liệu công thức cập nhật được phản ánh trên trang chi tiết.
  - Công thức không có đủ dữ liệu cần thiết không được đưa vào quy trình tính toán và tạo giỏ hàng.

#### **F16. Quản lý quy cách đóng gói, giá và tồn kho**

- **Mô tả:** Quản lý các quy cách bán sản phẩm, giá bán, số lượng tồn kho và mối liên kết giữa nguyên liệu trong công thức với sản phẩm thương mại.
- **Người sử dụng:** Admin.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Admin có thể cập nhật giá, quy cách đóng gói và tồn kho.
  - Mỗi quy cách đóng gói có đơn vị và lượng đóng gói xác định.
  - Hệ thống sử dụng dữ liệu quy cách đã lưu khi tính số gói cần mua.
  - Thay đổi giá được phản ánh trong chi phí dự kiến của giỏ hàng mới.
  - Số lượng đặt mua không được vượt quá tồn kho khả dụng.

#### **F17. Quản lý và xử lý đơn hàng**

- **Mô tả:** Cho phép Admin xem danh sách đơn hàng, xem chi tiết và cập nhật trạng thái xử lý.
- **Người sử dụng:** Admin, Customer.
- **Mức độ ưu tiên:** Must.
- **Tiêu chí nghiệm thu:**
  - Admin xem được mã đơn, thông tin nhận hàng, sản phẩm, số lượng và tổng tiền.
  - Admin có thể cập nhật trạng thái đơn hàng theo quy trình được thống nhất.
  - Khách hàng chỉ xem được các đơn hàng thuộc tài khoản của mình nếu chức năng lịch sử đơn hàng được cung cấp.
  - Trạng thái đơn hàng được hiển thị nhất quán giữa khu vực quản trị và giao diện khách hàng.
  - Các thao tác cập nhật trạng thái không cho phép người dùng thông thường sửa dữ liệu đơn hàng.

#### **F18. Đăng ký, đăng nhập và tài khoản**

- **Mô tả:** Cho phép khách hàng tạo tài khoản, đăng nhập và quản lý thông tin cá nhân cơ bản.
- **Người sử dụng:** Guest, Customer, Admin.
- **Mức độ ưu tiên:** Should.
- **Tiêu chí nghiệm thu:**
  - Người dùng có thể đăng ký với thông tin hợp lệ.
  - Hệ thống xử lý trường hợp tài khoản đã tồn tại.
  - Người dùng có thể đăng nhập bằng thông tin xác thực hợp lệ.
  - Người dùng không thể truy cập chức năng quản trị nếu không có quyền.
  - Quy trình đặt hàng không bắt buộc phải đăng nhập nếu nhóm triển khai hỗ trợ mua hàng với tư cách khách vãng lai.

#### **F19. Lịch sử và trạng thái đơn hàng**

- **Mô tả:** Cho phép khách hàng đã đăng nhập xem các đơn hàng thuộc tài khoản của mình và trạng thái hiện tại.
- **Người sử dụng:** Customer, Admin.
- **Mức độ ưu tiên:** Should.
- **Tiêu chí nghiệm thu:**
  - Khách hàng xem được danh sách đơn hàng của chính mình.
  - Mỗi đơn hàng hiển thị mã đơn, ngày đặt, tổng tiền và trạng thái.
  - Khách hàng không thể xem thông tin đơn hàng của tài khoản khác.
  - Trạng thái hiển thị khớp với trạng thái được quản trị viên cập nhật.

#### **F20. Mã giảm giá**

- **Mô tả:** Cho phép khách hàng nhập mã giảm giá hợp lệ khi đặt hàng.
- **Người sử dụng:** Guest, Customer, Admin.
- **Mức độ ưu tiên:** Could.
- **Tiêu chí nghiệm thu:**
  - Mã hợp lệ được áp dụng theo điều kiện đã cấu hình.
  - Mã không hợp lệ, hết hạn hoặc không đạt điều kiện được thông báo.
  - Số tiền giảm không vượt quá giới hạn được quy định.
  - Tổng tiền sau giảm giá được tính lại chính xác.

#### **F21. Đánh giá sản phẩm**

- **Mô tả:** Cho phép khách hàng gửi đánh giá cho sản phẩm theo quy định của website.
- **Người sử dụng:** Customer, Admin.
- **Mức độ ưu tiên:** Could.
- **Tiêu chí nghiệm thu:**
  - Khách hàng có thể gửi đánh giá khi đáp ứng điều kiện được quy định.
  - Nội dung đánh giá được kiểm tra trước khi lưu.
  - Đánh giá được gắn với đúng sản phẩm.
  - Admin có thể quản lý hoặc ẩn nội dung không phù hợp theo quy tắc của website.

#### **F22. Quản lý chương trình khuyến mãi**

- **Mô tả:** Cho phép Admin tạo và cập nhật thông tin chương trình khuyến mãi được hiển thị trên website.
- **Người sử dụng:** Admin, Guest, Customer.
- **Mức độ ưu tiên:** Should.
- **Tiêu chí nghiệm thu:**
  - Admin có thể cập nhật nội dung và thời gian chương trình.
  - Chương trình đã hết hạn không được hiển thị như chương trình đang diễn ra.
  - Giá khuyến mãi, nếu có, phải được áp dụng nhất quán với quy tắc giá đã cấu hình.

#### **F23. Yêu cầu hủy đơn hàng**

- **Mô tả:** Cho phép khách hàng gửi yêu cầu hủy đơn theo điều kiện và trạng thái đơn hàng được quy định.
- **Người sử dụng:** Customer, Admin.
- **Mức độ ưu tiên:** Should.
- **Tiêu chí nghiệm thu:**
  - Khách hàng chỉ có thể gửi yêu cầu hủy khi đơn hàng đáp ứng điều kiện.
  - Hệ thống thông báo nếu đơn hàng không còn đủ điều kiện hủy.
  - Yêu cầu hủy được lưu để Admin xử lý.
  - Trạng thái đơn hàng được cập nhật theo kết quả xử lý, không tự động hủy các đơn đã ở trạng thái không cho phép.

#### **F24. Thanh toán trực tuyến**

- **Mô tả:** Tích hợp một phương thức thanh toán trực tuyến thông qua nhà cung cấp phù hợp.
- **Người sử dụng:** Customer, Admin.
- **Mức độ ưu tiên:** Could; cần xác minh khả năng tích hợp.
- **Tiêu chí nghiệm thu:**
  - Chỉ triển khai khi nhóm thống nhất nhà cung cấp và môi trường thử nghiệm.
  - Kết quả thanh toán được xác minh trước khi cập nhật trạng thái thanh toán.
  - Giao dịch thất bại không được ghi nhận là thanh toán thành công.
  - Thông tin bí mật và khóa tích hợp không được công khai trong mã nguồn.

#### **F25. Tích hợp vận chuyển**

- **Mô tả:** Tích hợp dịch vụ vận chuyển để tính phí hoặc hỗ trợ theo dõi giao hàng.
- **Người sử dụng:** Customer, Admin.
- **Mức độ ưu tiên:** Could; cần xác minh khả năng tích hợp.
- **Tiêu chí nghiệm thu:**
  - Chỉ triển khai khi nhóm thống nhất nhà cung cấp và phạm vi tích hợp.
  - Phí vận chuyển được hiển thị rõ ràng trước khi đặt hàng.
  - Khi dịch vụ ngoài không khả dụng, website không được hiển thị phí vận chuyển chưa được xác nhận như dữ liệu chính xác.

#### **F26. Lưu danh sách nguyên liệu sẵn có**

- **Mô tả:** Cho phép khách hàng lưu danh sách nguyên liệu và dụng cụ đang có để hỗ trợ lựa chọn mua hàng trong những lần tiếp theo.
- **Người sử dụng:** Customer.
- **Mức độ ưu tiên:** Could.
- **Tiêu chí nghiệm thu:**
  - Danh sách được lưu theo tài khoản khách hàng.
  - Khách hàng có thể thêm hoặc xóa nguyên liệu trong danh sách.
  - Hệ thống chỉ đề xuất mua các nguyên liệu chưa được đánh dấu là đã có, theo quy tắc đã cấu hình.
  - Dữ liệu giữa các tài khoản được tách biệt.

#### **F27. Chatbot hỗ trợ**

- **Mô tả:** Cung cấp công cụ hỏi đáp về sản phẩm, công thức và cách sử dụng website.
- **Người sử dụng:** Guest, Customer.
- **Mức độ ưu tiên:** Could.
- **Tiêu chí nghiệm thu:**
  - Chatbot trả lời được các câu hỏi nằm trong phạm vi nội dung được cấu hình.
  - Câu hỏi ngoài phạm vi được thông báo rõ hoặc hướng người dùng đến kênh hỗ trợ.
  - Chatbot không được tự khẳng định thông tin về giá, tồn kho hoặc đơn hàng khi chưa có dữ liệu xác thực.

#### **F28. Gợi ý sản phẩm hoặc công thức**

- **Mô tả:** Đề xuất sản phẩm hoặc công thức dựa trên danh mục, loại bánh hoặc dữ liệu tương tác sẵn có.
- **Người sử dụng:** Guest, Customer.
- **Mức độ ưu tiên:** Could.
- **Tiêu chí nghiệm thu:**
  - Các gợi ý phải liên quan đến danh mục hoặc tiêu chí được lựa chọn.
  - Chỉ gợi ý sản phẩm đang được phép hiển thị và có thông tin hợp lệ.
  - Nếu chưa đủ dữ liệu để cá nhân hóa, website hiển thị các sản phẩm hoặc công thức nổi bật thay thế.

## **5. Yêu cầu phi chức năng**

### **NFR01. Khả năng đáp ứng nhiều kích thước màn hình**

Website cần hiển thị và sử dụng được trên máy tính, máy tính bảng và điện thoại. Các thành phần như menu, danh sách sản phẩm, biểu mẫu và giỏ hàng không được chồng lấn làm cản trở thao tác chính.

### **NFR02. Kiểm tra dữ liệu đầu vào**

Các trường dữ liệu như giá, số lượng, số phần bánh, định lượng nguyên liệu và thông tin nhận hàng phải được kiểm tra trước khi xử lý. Dữ liệu không hợp lệ phải được từ chối hoặc yêu cầu người dùng nhập lại.

### **NFR03. Tính chính xác của phép tính**

- Phép quy đổi định lượng phải tuân theo công thức đã xác định.
- Số gói mua được tính bằng cách làm tròn lên lượng cần thiết chia cho lượng trong mỗi gói.
- Tổng tiền phải dựa trên giá bán và số lượng hợp lệ.
- Các phép tính phải được kiểm tra bằng bộ dữ liệu thử nghiệm có kết quả mong đợi xác định trước.

### **NFR04. Bảo vệ quyền truy cập**

Các chức năng quản trị phải được giới hạn cho tài khoản có quyền phù hợp. Người dùng thông thường không được tự ý sửa sản phẩm, tồn kho, công thức hoặc đơn hàng của người khác.

### **NFR05. Bảo vệ thông tin**

Website không được công khai mật khẩu, khóa API, thông tin xác thực hoặc dữ liệu cá nhân không cần thiết. Thông tin khách hàng chỉ được sử dụng trong phạm vi phục vụ hoạt động của website.

### **NFR06. Tính nhất quán dữ liệu**

Tên sản phẩm, giá, quy cách đóng gói, tồn kho và trạng thái đơn hàng phải được sử dụng nhất quán giữa trang chi tiết, giỏ hàng, bước đặt hàng và khu vực quản trị.

### **NFR07. Khả năng sử dụng**

Các thao tác chính - tìm công thức, thay đổi số phần, xem định lượng, chọn sản phẩm và tạo giỏ hàng - cần có hướng dẫn rõ ràng. Thông báo lỗi phải nêu được vấn đề và cách xử lý khi có thể.

### **NFR08. Khả năng bảo trì mã nguồn**

Mã nguồn cần được tổ chức theo chức năng, có tên tệp và tên biến dễ hiểu. Logic quy đổi định lượng và ghép quy cách đóng gói cần được tách biệt đủ rõ để có thể kiểm thử và sửa đổi.

### **NFR09. Tính tương thích**

Website cần hoạt động trên các trình duyệt phổ biến mà nhóm lựa chọn để kiểm thử. Các chức năng quan trọng không được phụ thuộc vào một thao tác chỉ khả dụng trên một loại thiết bị duy nhất.

### **NFR10. Khả năng kiểm thử**

Các luồng chính phải có kịch bản kiểm thử, dữ liệu đầu vào và kết quả mong đợi. Tối thiểu cần kiểm thử quy đổi định lượng, tính số gói, tính tổng tiền, kiểm tra tồn kho, tạo giỏ hàng và đặt hàng.

## **6. Giới hạn và giả định**

### **Giới hạn dự án**

- Thời gian thực hiện dự kiến là 8 tuần.
- Quy mô nhóm dự kiến là 8 thành viên.
- Dự án được thực hiện trong khuôn khổ học phần Phát triển ứng dụng WEB/TMĐT.
- Nguồn lực và thời gian có giới hạn nên không triển khai toàn bộ chức năng nâng cao ngay trong phiên bản đầu tiên.
- Các chức năng cần kết nối dịch vụ bên thứ ba phụ thuộc vào tài liệu kỹ thuật, quyền truy cập và môi trường thử nghiệm của nhà cung cấp.
- Độ chính xác của kết quả tính toán phụ thuộc vào dữ liệu công thức, đơn vị đo, quy cách đóng gói và giá bán do nhóm cấu hình.
- Website sử dụng dữ liệu sản phẩm, công thức và đơn hàng phục vụ học tập; không mặc định có hệ thống vận hành thương mại thực tế.

### **Giả định**

- Mỗi công thức có số phần gốc và định lượng nguyên liệu hợp lệ.
- Nguyên liệu trong công thức có thể được liên kết với một hoặc nhiều sản phẩm đang bán.
- Mỗi quy cách đóng gói có lượng đóng gói, đơn vị đo và giá bán xác định.
- Hệ thống sử dụng quy tắc làm tròn lên để xác định số gói cần mua; phiên bản đầu tiên ưu tiên quy tắc đơn giản, dễ kiểm tra.
- Giá bán và tồn kho được Admin cập nhật trong hệ thống.
- Phương thức COD được sử dụng làm phương thức thanh toán cơ bản trong phiên bản đầu tiên.
- Phí vận chuyển được xử lý theo quy tắc đơn giản do nhóm thống nhất; việc tích hợp API vận chuyển chưa được mặc định là bắt buộc.
- Công nghệ cuối cùng cần được các thành viên xác nhận. WordPress/WooCommerce là phương án có thể xem xét để tận dụng chức năng thương mại điện tử có sẵn; Laravel là phương án thay thế nếu nhóm thống nhất phát triển theo hướng tự xây dựng nhiều thành phần.
- Việc triển khai và nghiệm thu từng chức năng phụ thuộc vào kết quả phân công, tích hợp và kiểm thử của nhóm.




-----------------------------------------------------------------
1. Nguyên tắc chung của dự án
1. BakeMate là website thương mại điện tử chuyên kinh doanh nguyên liệu, dụng cụ và phụ kiện làm bánh, kết hợp nội dung công thức với quy trình mua sắm.
2. Định hướng trải nghiệm cốt lõi là Recipe-to-Cart: người dùng có thể bắt đầu từ công thức, điều chỉnh số phần, xem định lượng, chọn sản phẩm/quy cách phù hợp và thêm các mặt hàng đã chọn vào giỏ.
3. Mọi thay đổi phải phục vụ yêu cầu đã thống nhất, không tự ý biến BakeMate thành website bán hàng đa ngành hoặc thay đổi luồng nghiệp vụ cốt lõi.
4. Ưu tiên tận dụng cấu trúc, component, hàm tiện ích và thư viện hiện có. Không tạo thêm cách triển khai thứ hai nếu chức năng tương tự đã tồn tại.
5. Không tự ý thay đổi kiến trúc lớn, đổi công nghệ, xóa chức năng đang hoạt động hoặc đổi cấu trúc dữ liệu dùng chung khi chưa trao đổi với nhóm.
6. Mỗi thay đổi cần có phạm vi rõ ràng, dễ kiểm tra và hạn chế ảnh hưởng đến các trang khác.
7. Không đưa dữ liệu giả vào luồng được giới thiệu là dữ liệu thật. Nếu dùng dữ liệu mẫu/demo, phải xác định rõ mục đích và vị trí sử dụng.
2. Quy chuẩn giao diện UI/UX
2.1. Nhận diện thương hiệu và Design Tokens
Sử dụng thống nhất bảng màu và kiểu chữ hiện có của BakeMate:
Token	Giá trị	Cách sử dụng
--primary-color	#70452B	Màu nâu chủ đạo: header, footer, tiêu đề và nội dung quan trọng
--bg-color	#FFF8ED	Nền kem sáng của website và các khu vực cần tạo cảm giác ấm áp
--secondary-color	#F2D9A6	Vàng kem cho viền, nền nhấn nhẹ và trạng thái được chọn
--accent-sub	#C88B52	Caramel cho nội dung phụ, đường viền và chi tiết trang trí
--accent-cta	#F59E0B	Vàng mật ong cho CTA, giá hoặc trạng thái tương tác nổi bật
--font-main	'Be Vietnam Pro', sans-serif	Phông chữ thống nhất trên toàn hệ thống


Quy tắc:
- Ưu tiên dùng CSS variables đã khai báo trong stylesheet chung; không rải mã màu tùy ý ở từng trang.
- Chỉ bổ sung token mới khi thật sự cần thiết và phải đặt tên có ý nghĩa.
- Không dùng màu quá chói hoặc thêm bảng màu mới làm mất nhận diện nâu – kem – caramel.
- Bảo đảm độ tương phản đủ để đọc được chữ, giá, trạng thái và thông báo.
2.2. Bố cục và thành phần dùng chung
- Các trang cùng phân hệ phải dùng chung cách trình bày header, navigation, footer, container, nút, form, thẻ sản phẩm và thông báo.
- Ưu tiên tái sử dụng thành phần đã có thay vì sao chép markup rồi chỉnh sửa riêng ở từng trang.
- Nội dung chính cần có thứ bậc rõ: tiêu đề trang, tiêu đề khu vực, nội dung, thông tin phụ và CTA.
- Giữ khoảng cách, bo góc, độ rộng nội dung và căn lề nhất quán.
- Không để nội dung bị tràn ngang, đè lên nhau hoặc bị che bởi header cố định.
- Các trang quản trị có thể có bố cục riêng phù hợp nghiệp vụ nhưng vẫn phải giữ hệ thống màu, font và quy tắc trạng thái thống nhất.
2.3. Header, navigation và footer
- Giữ cấu trúc điều hướng chung giữa các trang; tên menu phải ngắn gọn, dễ hiểu và trỏ đúng địa chỉ.
- Trạng thái trang hiện tại (active) phải chính xác; không đánh dấu nhầm menu khi người dùng đang ở giỏ hàng, thanh toán hoặc trang chi tiết.
- Badge số lượng giỏ hàng phải đồng bộ với dữ liệu giỏ hàng thực tế.
- Footer cần thống nhất nội dung và liên kết trên các trang thuộc cùng phân hệ.
- Khi thay đổi header/footer dùng chung, kiểm tra tất cả trang đang sử dụng thành phần đó.
2.4. Icon, hình ảnh và nội dung
- Không sử dụng emoji làm icon giao diện. Ưu tiên SVG inline hoặc bộ icon đã có trong dự án để bảo đảm nét vẽ đồng nhất.
- Không dùng ký tự emoji thay cho icon giỏ hàng, tìm kiếm, tài khoản, yêu thích, voucher hoặc điều hướng.
- Hình ảnh sản phẩm cần đúng sản phẩm, rõ nét, không méo tỷ lệ và có kích thước hiển thị nhất quán.
- Dùng alt mô tả nội dung ảnh; ảnh trang trí có thể dùng alt="".
- Ưu tiên object-fit: cover cho ảnh thẻ sản phẩm khi thiết kế yêu cầu ảnh lấp đầy khung; dùng contain cho ảnh cần thấy trọn bao bì/sản phẩm.
- Không tự ý thay ảnh, logo, banner hoặc nội dung thương hiệu nếu chưa có lý do và xác nhận.
- Giá tiền hiển thị theo định dạng Việt Nam, thống nhất đơn vị ₫/`đ` theo cách đang dùng trong dự án.
2.5. Trạng thái giao diện
Các thành phần có tương tác cần thể hiện đầy đủ trạng thái:
- Bình thường (default).
- Hover và focus.
- Đang được chọn/đang hoạt động (active/selected).
- Đang tải (loading), nếu có xử lý bất đồng bộ.
- Thành công (success).
- Lỗi (error).
- Không có dữ liệu (empty state).
- Vô hiệu hóa (disabled).
Thông báo cần nói rõ vấn đề và hướng xử lý. Không chỉ đổi màu mà không có nội dung giải thích.
2.6. Responsive
Thiết kế và kiểm tra tối thiểu tại các mốc tham chiếu:
Thiết bị	Chiều rộng tham chiếu
Desktop	1366px
Tablet	768px
Mobile	390px


- Có thể bổ sung breakpoint khi layout thực tế cần, nhưng phải giữ trải nghiệm liên tục giữa các kích thước.
- Dùng CSS Grid/Flexbox và đơn vị linh hoạt; tránh cố định chiều rộng khiến nội dung tràn trên mobile.
- Trên màn hình nhỏ, menu, lưới sản phẩm, form, bảng, giỏ hàng và khu vực tóm tắt đơn hàng phải được sắp xếp lại hợp lý.
- Nút và vùng chạm phải đủ lớn để thao tác bằng ngón tay.
- Không ẩn chức năng quan trọng chỉ để giải quyết lỗi tràn màn hình.
- Kiểm tra cả nội dung dài, tên sản phẩm dài, ảnh thiếu và dữ liệu rỗng.
3. Quy chuẩn HTML
1. Ưu tiên HTML5 semantic: header, nav, main, section, article, aside, footer khi phù hợp.
2. Mỗi trang chỉ nên có một tiêu đề chính h1; các cấp tiêu đề phải theo thứ tự hợp lý.
3. Dùng button cho thao tác, a cho điều hướng; không dùng thẻ div giả làm nút nếu không cần thiết.
4. Form phải có label gắn với input tương ứng; dùng đúng kiểu input (email, tel, number, password...).
5. Các nút trong form cần khai báo type rõ ràng (button, submit) để tránh submit ngoài ý muốn.
6. Dùng thuộc tính required, min, max, maxlength, autocomplete phù hợp; tuy nhiên validation phía trình duyệt không thay thế validation phía máy chủ.
7. Không đặt nhiều phần tử có cùng id trong một trang.
8. Tránh inline CSS và inline JavaScript. Đưa style vào stylesheet, logic vào file JS phù hợp.
9. Các trang PHP cần escape dữ liệu đầu ra theo ngữ cảnh; không in trực tiếp dữ liệu người dùng vào HTML.
10. Liên kết, ảnh, script và stylesheet phải dùng đường dẫn phù hợp với cấu trúc triển khai, tránh đường dẫn tuyệt đối phụ thuộc máy cá nhân.
4. Quy chuẩn CSS
4.1. Tổ chức CSS
- Ưu tiên stylesheet dùng chung cho token, reset, layout và component dùng trên nhiều trang.
- CSS riêng của một trang hoặc một module cần được nhóm rõ ràng, tránh ghi đè tràn lan.
- Không tạo nhiều selector khác nhau cùng điều khiển một component nếu có thể gom về một quy tắc chuẩn.
- Hạn chế !important; chỉ dùng khi có lý do kỹ thuật rõ ràng.
- Không dùng inline style để xử lý các trạng thái có thể biểu diễn bằng class.
4.2. Đặt tên class
- Dùng tên class mô tả chức năng hoặc thành phần, ưu tiên chữ thường và dấu gạch ngang.
- Có thể dùng quy ước BEM khi component đủ phức tạp: .product-card, .product-card__price, .product-card--featured.
- Tránh tên chung chung như .box1, .text2, .left, .abc.
- Class JavaScript nên có tiền tố riêng như .js-add-to-cart; không phụ thuộc vào class trình bày để bắt sự kiện nếu có thể tránh.
4.3. Quy tắc tránh xung đột
- Trước khi thêm CSS, tìm selector tương tự trong stylesheet hiện có.
- Hạn chế selector quá rộng như div, section, button, input nếu có thể ảnh hưởng trang khác.
- Không chỉnh sửa style dùng chung chỉ để sửa một trang nếu có thể giới hạn selector theo component/trang.
- Sau khi sửa CSS chung, kiểm tra ít nhất trang chủ, danh sách sản phẩm, chi tiết sản phẩm, công thức, giỏ hàng và các trang quản trị có sử dụng style đó.
5. Quy chuẩn JavaScript
5.1. Nguyên tắc chung
- Sử dụng JavaScript thuần theo chuẩn ES6+ phù hợp với cấu trúc hiện tại; không tự ý chuyển sang React, Vue, TypeScript hoặc framework khác nếu chưa được nhóm thống nhất.
- Giữ code theo module/chức năng; không dồn toàn bộ logic vào một file hoặc viết script dài trực tiếp trong HTML/PHP.
- Ưu tiên const; dùng let khi cần gán lại; hạn chế var.
- Đặt tên biến/hàm thể hiện đúng mục đích; thống nhất camelCase cho biến và hàm.
- Tách phần đọc dữ liệu, xử lý nghiệp vụ, cập nhật giao diện và thông báo khi hợp lý.
- Tránh lặp code; tái sử dụng hàm tiện ích đã có.
- Không tạo biến/hàm global nếu không cần thiết. Nếu dự án đang dùng IIFE hoặc namespace để đóng gói module, tiếp tục theo cách đó.
- Không thêm thư viện ngoài chỉ để xử lý tác vụ nhỏ nếu JavaScript hiện có đáp ứng được.
5.2. DOM và sự kiện
- Chỉ truy vấn và thao tác với DOM sau khi DOM đã sẵn sàng hoặc theo cơ chế khởi tạo hiện có.
- Kiểm tra phần tử tồn tại trước khi thao tác, đặc biệt khi một file JS có thể được dùng ở nhiều trang.
- Ưu tiên addEventListener; tránh gắn sự kiện inline như onclick trong HTML.
- Không đăng ký listener lặp lại mỗi lần render nếu không có cơ chế kiểm soát.
- Khi render dữ liệu động, không nối trực tiếp nội dung người dùng vào innerHTML. Ưu tiên textContent, createElement hoặc hàm escape phù hợp.
- Với nội dung HTML cần render động, phải kiểm soát nguồn dữ liệu và xử lý nguy cơ XSS.
5.3. Dữ liệu và bất đồng bộ
- Dữ liệu từ URL, form, localStorage, API hoặc server đều phải được xem là dữ liệu chưa tin cậy và cần kiểm tra.
- Dùng URLSearchParams để đọc query string; không tự tách chuỗi URL bằng các thao tác dễ sai.
- Dùng try...catch khi đọc/ghi JSON, localStorage hoặc gọi API có khả năng lỗi.
- Với fetch, cần kiểm tra response.ok, xử lý lỗi mạng và trường hợp response không đúng định dạng mong đợi.
- Có trạng thái loading và thông báo lỗi phù hợp cho thao tác bất đồng bộ.
- Không giả lập thành công khi API hoặc giao dịch chưa trả kết quả xác nhận.
5.4. Quy ước lưu trữ phía trình duyệt
- Chỉ lưu dữ liệu cần thiết; không lưu mật khẩu, token nhạy cảm hoặc thông tin thanh toán bí mật trong localStorage.
- Không tự ý đổi tên key localStorage đang được các trang dùng chung.
- Khi thay đổi cấu trúc dữ liệu lưu trữ, cần có xử lý tương thích dữ liệu cũ hoặc thông báo cách làm sạch dữ liệu thử nghiệm.
- Không xem localStorage là nguồn dữ liệu có thẩm quyền cho giá, tồn kho, quyền Admin hoặc trạng thái thanh toán.
- Nếu dữ liệu đã được chuyển sang Backend/Database, các trang cần lấy dữ liệu theo luồng thống nhất thay vì tự duy trì bản sao không đồng bộ.
6. Quy chuẩn nghiệp vụ đặc thù BakeMate
6.1. Recipe-to-Cart
Đây là luồng nghiệp vụ trọng tâm và không được làm sai lệch khi chỉnh sửa:
1. Người dùng chọn công thức.
2. Hệ thống hiển thị số phần gốc, nguyên liệu, định lượng và đơn vị đo.
3. Người dùng thay đổi số phần cần làm.
4. Hệ thống tính lại định lượng theo công thức:
   Định lượng mới = Định lượng gốc × Số phần mới / Số phần gốc
5. Hệ thống đối chiếu định lượng mới với quy cách đóng gói của sản phẩm đang kinh doanh.
6. Số gói cần mua được tính theo nguyên tắc làm tròn lên:
   Số gói cần mua = Math.ceil(Định lượng cần dùng / Lượng trong một gói)
7. Hiển thị rõ lượng cần dùng, quy cách, số gói cần mua, lượng dư dự kiến (nếu xác định được) và chi phí.
8. Người dùng được chọn/bỏ chọn các sản phẩm hoặc dụng cụ theo đúng quy tắc nghiệp vụ.
9. Chỉ những mặt hàng được chọn và hợp lệ mới được thêm vào giỏ.
Yêu cầu bắt buộc:
- Không sửa định lượng gốc của công thức chỉ vì người dùng thay đổi số phần trên giao diện.
- Không cộng/trừ hoặc quy đổi các đơn vị không tương thích nếu chưa có quy tắc chuyển đổi rõ ràng.
- Không tự chọn sản phẩm thay thế khi không tìm thấy liên kết phù hợp.
- Không đưa dụng cụ đã bỏ chọn vào giỏ.
- Không làm mất thông tin nguồn gốc combo/công thức khi chuyển sang giỏ hàng.
- Kết quả tính toán phải được kiểm tra với dữ liệu mẫu có kết quả mong đợi.
6.2. Giỏ hàng
- Giỏ hàng phải thể hiện đúng tên, ảnh, quy cách, đơn giá, số lượng và thành tiền.
- Khi thay đổi số lượng, phải kiểm tra số lượng hợp lệ và tồn kho theo dữ liệu có thẩm quyền.
- Tổng tiền phải được tính lại từ dữ liệu giỏ hàng, không lấy con số hiển thị trên giao diện làm nguồn xác nhận.
- Khi xóa sản phẩm hoặc xóa nhóm combo, cần cập nhật danh sách, tổng tiền và badge giỏ hàng.
- Nếu giỏ hàng có hàng mua lẻ và sản phẩm từ nhiều công thức, phải giữ được sự phân biệt nhóm theo cấu trúc dữ liệu hiện tại.
- Khi giỏ hàng rỗng, hiển thị empty state và đường dẫn quay lại mua sắm.
6.3. Đặt hàng và thanh toán
- Kiểm tra dữ liệu nhận hàng ở cả Frontend và Backend.
- Giá, số lượng, khuyến mãi, phí vận chuyển và tổng thanh toán phải được tính/đối chiếu lại ở phía máy chủ trước khi tạo đơn.
- Không tin tưởng giá hoặc tổng tiền do trình duyệt gửi lên.
- Không thông báo thanh toán thành công chỉ dựa trên việc người dùng quay lại trang thành công.
- Với cổng thanh toán, chỉ cập nhật trạng thái giao dịch sau khi Backend xác minh phản hồi/chữ ký theo tài liệu nhà cung cấp.
- Xử lý rõ các trạng thái chờ thanh toán, thành công, thất bại, hết hạn hoặc bị hủy.
- Không để người dùng gửi lặp thao tác tạo đơn dẫn đến đơn hàng trùng ngoài ý muốn; cần kiểm tra/đối soát theo cơ chế hiện có.
7. Quy chuẩn PHP và Backend
7.1. Kiến trúc và phân lớp
- Tôn trọng kiến trúc PHP/MVC và các thư mục hiện có (config, core, controllers, models, views, database, public...).
- Controller tiếp nhận request, kiểm tra dữ liệu đầu vào và điều phối xử lý; không viết truy vấn SQL phức tạp hoặc toàn bộ giao diện trong controller.
- Model chịu trách nhiệm truy xuất và thao tác dữ liệu theo cấu trúc dự án.
- View tập trung hiển thị; hạn chế nhúng nghiệp vụ vào file giao diện.
- Logic dùng chung nên đặt ở lớp/helper phù hợp, không sao chép giữa nhiều controller.
- Không tự tạo một router, kết nối Database hoặc cơ chế xác thực thứ hai nếu dự án đã có thành phần tương ứng.
7.2. Request, response và validation
- Kiểm tra method, tham số, kiểu dữ liệu, giá trị bắt buộc và quyền truy cập trước khi xử lý.
- Chuẩn hóa response theo quy ước hiện có của dự án; không để mỗi endpoint trả một cấu trúc tùy ý.
- Dùng HTTP status code phù hợp.
- Thông báo cho người dùng không được làm lộ đường dẫn máy chủ, câu SQL, stack trace hoặc thông tin cấu hình.
- Validate phía máy chủ là bắt buộc, kể cả khi Frontend đã validate.
7.3. Database
- Sử dụng cơ chế kết nối Database dùng chung hiện tại; không tạo kết nối rời rạc trong từng file.
- Dùng prepared statements/parameter binding khi truy vấn có dữ liệu đầu vào.
- Không nối chuỗi trực tiếp dữ liệu người dùng vào SQL.
- Các thao tác nhiều bước có liên quan đến nhau cần cân nhắc transaction để tránh dữ liệu cập nhật dở dang.
- Không tự ý đổi tên bảng, cột, khóa chính/ngoại hoặc kiểu dữ liệu đang được nhiều phần mã nguồn sử dụng.
- Khi thay đổi schema, phải cập nhật tài liệu SQL/migration/seed liên quan và kiểm tra các chức năng phụ thuộc.
- Dữ liệu mẫu phải nhất quán giữa sản phẩm, quy cách, công thức, nguyên liệu liên kết và tồn kho.
7.4. Xác thực và phân quyền
- Kiểm tra quyền ở Backend cho mọi chức năng quản trị; ẩn nút trên giao diện không được xem là biện pháp phân quyền.
- Không cho phép người dùng truy cập hoặc sửa dữ liệu của tài khoản khác.
- Không lưu mật khẩu dạng văn bản thuần; sử dụng cơ chế hash an toàn phù hợp với PHP và cấu trúc hiện tại.
- Session/cookie cần được xử lý theo cấu hình bảo mật hiện có.
- Những thao tác thay đổi dữ liệu quan trọng cần kiểm tra CSRF theo cơ chế dự án đang áp dụng.
8. Bảo mật và cấu hình tích hợp
1. Không commit .env, mật khẩu Database, API key, token, secret, private key hoặc thông tin xác thực thật.
2. Cập nhật .env.example bằng tên biến và giá trị mẫu không nhạy cảm khi thêm cấu hình mới.
3. Không hard-code thông tin bí mật trong JavaScript chạy trên trình duyệt.
4. API key dùng ở phía máy chủ phải được đọc từ biến môi trường/cấu hình an toàn.
5. Escape dữ liệu khi hiển thị HTML; kiểm tra upload file về loại, kích thước và tên file.
6. Không tắt xác thực chữ ký webhook, kiểm tra quyền hoặc validation chỉ để làm cho demo chạy được.
7. Với SePay/VietQR/VNPay hoặc dịch vụ bên thứ ba, cần kiểm tra tài liệu tích hợp, môi trường sandbox và quy trình xác minh kết quả trước khi sửa.
8. Log không được ghi mật khẩu, token, thông tin thẻ hoặc dữ liệu cá nhân nhạy cảm.
9. Không dùng dữ liệu cá nhân thật trong kiểm thử nếu chưa được cho phép.
9. Quy ước tổ chức mã nguồn và đặt tên
- Tên file/thư mục: chữ thường, dùng dấu gạch ngang hoặc quy ước hiện có của thư mục đó; không đặt tên tùy tiện.
- JavaScript: camelCase cho biến/hàm; PascalCase chỉ dùng khi quy ước hiện có yêu cầu.
- CSS: tên class mô tả vai trò; ưu tiên BEM cho component phức tạp.
- PHP: giữ chuẩn đặt tên đang được áp dụng trong codebase; không trộn nhiều kiểu đặt tên trong cùng module.
- Hằng số cấu hình dùng tên dễ nhận biết và không chứa giá trị bí mật.
- Một file nên có trách nhiệm chính rõ ràng; tránh file tiện ích trở thành nơi chứa mọi logic.
- Không tạo file trùng chức năng hoặc bản sao có hậu tố final, new, final2 nếu không có lý do cần thiết.
- Xóa code chết, console.log, debug dump và comment lỗi thời trước khi hoàn tất thay đổi.
10. Quy trình Git và phối hợp nhóm
10.1. Trước khi sửa code
1. Pull/fetch thay đổi mới nhất từ nhánh làm việc theo quy trình nhóm.
2. Kiểm tra git status để không ghi đè thay đổi chưa commit của người khác.
3. Đọc REQUIREMENTS.md, AGENTS.md và tài liệu liên quan trong docs/.
4. Xác định file, chức năng và các trang có thể bị ảnh hưởng.
5. Nếu thay đổi ảnh hưởng kiến trúc, Database, API, giao diện dùng chung hoặc nghiệp vụ cốt lõi, cần trao đổi trước.
10.2. Trong khi sửa code
- Chỉ sửa những file cần thiết cho nhiệm vụ.
- Không format hoặc viết lại hàng loạt file không liên quan.
- Không xóa code của thành viên khác khi chưa xác định được mục đích.
- Không commit file môi trường, file log cá nhân, cache hoặc dữ liệu phát sinh không cần thiết.
- Chia thay đổi thành commit nhỏ, có nội dung rõ ràng.
10.3. Quy ước commit đề xuất
Dùng tiền tố mô tả loại thay đổi:
- feat: thêm chức năng.
- fix: sửa lỗi.
- ui: điều chỉnh giao diện.
- refactor: tái cấu trúc nhưng không đổi hành vi.
- docs: cập nhật tài liệu.
- style: chỉnh format/định dạng code không đổi logic.
- test: thêm hoặc cập nhật kiểm thử.
- chore: công việc cấu hình/bảo trì.
Ví dụ:
- feat: add recipe serving calculator
- fix: prevent cart quantity exceeding stock
- ui: improve checkout layout on mobile
- docs: update development requirements
10.4. Trước khi push/merge
- Kiểm tra git diff và git status.
- Chạy các kiểm tra phù hợp với phần đã sửa.
- Không push khi còn lỗi cú pháp hoặc chức năng chính bị hỏng.
- Nêu rõ file đã sửa, mục đích, cách kiểm thử và giới hạn còn tồn tại trong nội dung bàn giao/PR.
11. Quy chuẩn kiểm thử và nghiệm thu
Mỗi thay đổi cần kiểm tra tối thiểu:
11.1. Giao diện
- Desktop, tablet và mobile theo các mốc tham chiếu.
- Không tràn ngang, vỡ layout, che nút hoặc chữ khó đọc.
- Header, footer, navigation và badge hiển thị đúng.
- Kiểm tra trạng thái rỗng, lỗi, loading và dữ liệu dài.
11.2. Chức năng
- Thao tác đúng với dữ liệu hợp lệ.
- Có xử lý dữ liệu rỗng, thiếu, sai định dạng và giá trị biên.
- Không tạo dữ liệu trùng khi thao tác lặp.
- Dữ liệu sau thao tác được cập nhật nhất quán giữa các trang.
11.3. Các luồng BakeMate cần ưu tiên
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
11.4. Tiêu chí hoàn thành một thay đổi
Một thay đổi chỉ được xem là hoàn tất khi:
- Đáp ứng đúng yêu cầu đã thống nhất.
- Không làm hỏng chức năng liên quan đang hoạt động.
- Không phát sinh lỗi console hoặc lỗi PHP nghiêm trọng trong luồng đã kiểm tra.
- Giao diện hiển thị ổn định ở các kích thước phù hợp.
- Dữ liệu được kiểm tra và xử lý an toàn.
- Có mô tả ngắn về phần đã thay đổi và cách kiểm thử.
12. Tài liệu tham chiếu và thứ tự ưu tiên
Khi có điểm chưa thống nhất giữa các tài liệu, áp dụng thứ tự sau:
1. Yêu cầu mới nhất đã được cả nhóm xác nhận.
2. Đặc tả chức năng và phi chức năng trong REQUIREMENTS.md.
3. Quy chuẩn giao diện/kiến trúc trong docs/ui-design.md và các tài liệu kỹ thuật liên quan.
4. Hướng dẫn phối hợp trong AGENTS.md.
5. Hành vi thực tế của mã nguồn đang hoạt động, sau khi đã kiểm tra và xác nhận.
Nếu tài liệu cũ khác với trạng thái triển khai mới, không tự ý chọn một phía. Cần xác định phần nào đã được nhóm thống nhất cập nhật và chỉnh tài liệu tương ứng.
