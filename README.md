# HHT - Website Bán Hàng Công Nghệ

Dự án mẫu thực hành MVC PHP + MySQL cơ bản (FPT Polytechnic - Môn WD21302).

## 🚀 Giới Thiệu Dự Án
Website thương mại điện tử chuyên bán các sản phẩm công nghệ hiện đại:
- **Điện thoại:** iPhone 16 Pro Max, Samsung Galaxy S24 Ultra...
- **Laptop:** MacBook Pro M3, ASUS ROG Strix, Dell XPS 15...
- **Máy tính bảng:** iPad Pro M4, iPad Air...
- **Phụ kiện:** Tai nghe AirPods Pro 2, Sony WH-1000XM5, Chuột Logitech MX Master 3S, Bàn phím cơ DareU...

## 🌟 Chức Năng Nổi Bật
1. **Giao diện trang chủ hiện đại:**
   - Header với Logo HHT, thanh tìm kiếm thông minh, giỏ hàng đếm số lượng, khối đăng nhập/đăng xuất động.
   - Menu điều hướng theo danh mục và trang khuyến mãi.
   - Banner Slider quảng cáo sản phẩm công nghệ sinh động.
   - Khối dịch vụ cam kết chính hãng, giao hàng 2h, đổi trả 30 ngày.
   - Danh mục sản phẩm nổi bật.
   - Khối Sản phẩm nổi bật, Sản phẩm mới nhất, Sản phẩm khuyến mãi giảm sốc.
   - Footer thông tin cửa hàng, showroom, chính sách và liên hệ.
2. **Bộ lọc & Tìm kiếm:** Lọc sản phẩm theo danh mục và tìm kiếm theo tên ngay trên trang.
3. **Modal xem chi tiết:** Xem chi tiết cấu hình, thông số, mô tả sản phẩm.
4. **Giỏ hàng lưu trong PHP Session:** Thêm vào giỏ, tăng/giảm số lượng, xóa sản phẩm và tính tổng tiền đều do PHP xử lý; JavaScript chỉ gửi AJAX và thay HTML trả về để không tải lại trang.
5. **Xác thực và Phân quyền tài khoản qua MySQL (PHP Session):**
   - **Tài khoản Admin:**
     - Thông tin demo: **`admin`** | Mật khẩu: **`123456`**
     - Đăng nhập xong hiển thị huy hiệu **`ADMIN`** màu vàng trên Header.
     - Có quyền truy cập Bảng điều khiển Quản trị (`index.php?action=admin`).
     - **Chức năng Quản trị & Sửa Sản Phẩm:** Cho phép Admin xem danh sách sản phẩm, chỉnh sửa trực tiếp thông tin (Tên, Danh mục, Giá bán, Giá khuyến mãi, Tồn kho, Trạng thái kinh doanh, Hình ảnh, Mô tả) qua cửa sổ Modal hiện đại, được đồng bộ ngay vào MySQL (`products` + `product_colors` + `product_variants`) qua API `products-sync`, không còn lưu trong `localStorage`.
   - **Tài khoản Khách hàng (Customer):**
     - Trang đăng ký riêng: `index.php?action=register` với đầy đủ kiểm tra hợp lệ (Họ tên, Username, Email, Số điện thoại, Mật khẩu >= 6 ký tự).
     - Đăng ký thành công -> Có thể dùng tài khoản hoặc email vừa tạo để đăng nhập ngay lập tức.
     - Đăng nhập xong hiển thị tên khách hàng và huy hiệu **`KHÁCH HÀNG`** màu xanh trên Header.
     - **Phân quyền bảo vệ:** Khách hàng không thể truy cập trang Quản trị Admin (hệ thống sẽ tự động chặn và cảnh báo).
   - **Bảo mật và phiên làm việc:**
     - Mật khẩu hỗ trợ cả dạng plain (demo) và bcrypt (production) theo `PASSWORD_MODE`; code dùng `password_hash()` / `password_verify()` khi bật hash.
     - Chống tấn công CSRF bằng token cho form đăng nhập / đăng ký / đăng xuất và các request AJAX giỏ hàng / đặt hàng.
     - Duy trì trạng thái đăng nhập khi F5 tải lại trang (PHP Session).
     - Đăng xuất xóa phiên làm việc và trở về trạng thái chưa đăng nhập tức thì.

## 🗄️ Cơ Sở Dữ Liệu MySQL

- CSDL `hhta` được tạo và quản lý **trực tiếp bằng phpMyAdmin/MySQL**. Thư mục `database/` chỉ chứa file import/backup tùy chọn, không phải nguồn dữ liệu runtime.
- Cấu hình kết nối nằm trong `configs/env.php` (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USERNAME`, `DB_PASSWORD`).
- Bảng `users` gồm: `id`, `full_name`, `username`, `email`, `phone`, `password`, `role`, `created_at`, `updated_at`.
- Import file `database/hhta_products.sql` một lần để tạo 3 bảng sản phẩm và dữ liệu mẫu (9 sản phẩm, 20 màu, 28 biến thể). Sau đó quản lý dữ liệu trực tiếp trong phpMyAdmin.
- Import thêm `database/hhta_orders.sql` để tạo bảng `orders` phục vụ đặt hàng và lưu lịch sử đơn hàng.
- Dữ liệu sản phẩm nằm trong 3 bảng MySQL:
  - `products`: thông tin chung của sản phẩm (tên, thương hiệu, danh mục, mô tả, ảnh, giá thấp nhất, tổng kho, trạng thái...).
  - `product_colors`: danh sách màu sắc của từng sản phẩm (`name`, `hex`, `image`, `sort_order`).
  - `product_variants`: biến thể thực tế gồm màu + dung lượng/cấu hình + SKU + giá + giá gốc + tồn kho + ảnh.
- Trang chủ, sản phẩm nổi bật/mới/khuyến mãi, bộ lọc, tìm kiếm và chi tiết sản phẩm được **PHP render HTML trực tiếp từ MySQL**. Storefront không còn dùng `window.PRODUCTS` hay dữ liệu sản phẩm hardcode trong JavaScript.
- Admin thêm/sửa/xóa sản phẩm hoặc biến thể sẽ POST JSON tới `index.php?action=products-sync` (kiểm tra quyền admin + CSRF); PHP ghi lại vào cả 3 bảng MySQL.
- Giỏ hàng dùng `CartModel` + PHP Session, kiểm tra lại SKU, giá và tồn kho từ MySQL trước khi thêm/cập nhật.
- Đặt hàng dùng `OrderModel`: kiểm tra lại giá/tồn kho, lưu đơn vào bảng `orders`, trừ tồn kho trong cùng transaction rồi xóa giỏ hàng session.
- Tài khoản Admin mặc định: **`admin`** / **`123456`**.
- Mật khẩu đang lưu dạng **chữ/số bình thường** vì `PASSWORD_MODE = 'plain'` trong `configs/env.php` (dễ quan sát trong MySQL, phù hợp học tập/demo).
- Khi triển khai thật, đổi `PASSWORD_MODE` thành `'hash'` để bật mã hoá bcrypt. Code hỗ trợ đăng nhập cho cả tài khoản cũ (hash) và mới (plain).
- Cần tạo hash thủ công: `php tools/hash-password.php "matkhau"`.

## 🛠️ Hướng Dẫn Chạy Website

### Cách 1: Chạy bằng Laragon (Khuyên dùng)
1. Mở ứng dụng **Laragon**.
2. Nhấn nút **Start All** để khởi động Apache & MySQL.
3. Mở trình duyệt web và truy cập theo đường dẫn:
   `http://localhost/hhta/`

### Cách 2: Chạy bằng PHP Built-in Server
1. Mở Terminal / PowerShell tại thư mục dự án này.
2. Chạy lệnh:
   ```bash
   C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe -S localhost:8000
   ```
3. Mở trình duyệt và truy cập: `http://localhost:8000`

