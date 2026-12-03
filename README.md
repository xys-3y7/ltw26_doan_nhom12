# Hệ thống Quầy bán hàng Hội Sinh viên (HSV POS)

![PHP](https://img.shields.io/badge/PHP-%3E%3D%208.1-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-%3E%3D%208.0-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3.3-7952B3?logo=bootstrap&logoColor=white)

Ứng dụng web **Bán tại quầy (POS) & Quản lý Kho** xây dựng bằng **PHP 8+ & MySQL (PDO)**, thiết kế dành cho quầy tạp hóa – văn phòng phẩm của Hội Sinh viên hoặc căng tin ký túc xá.

---

## Tính năng chính

### 1. Quản lý nhiều quầy & Ca làm việc
- **Nhiều quầy bán song song**: Hỗ trợ mở nhiều quầy cùng lúc (`Q01`, `Q02`, `Q03`...), tự động khóa quầy đang có thu ngân trực ca để tránh mở trùng.
- **Mở – Chốt ca & Đối soát tiền mặt**:
  - Ghi nhận tiền đầu ca (`opening_cash`).
  - Tự động tổng hợp doanh thu theo phương thức thanh toán (`Tiền mặt`, `Chuyển khoản`, `Thẻ/QR`) và tính tiền mặt lý thuyết:
    $$\text{Tiền mặt lý thuyết} = \text{Tiền đầu ca} + \text{Doanh thu tiền mặt}$$
  - Nhập tiền thực kiểm (`actual_cash`) và tự động lưu chênh lệch (`cash_difference`).

### 2. Bán hàng tại quầy (POS) & In phiếu
- **Quét mã vạch & Tìm kiếm nhanh**: Nhấn `Enter` khi quét barcode để thêm nhanh vào giỏ; hỗ trợ tìm theo tên/SKU và lọc theo danh mục.
- **An toàn tồn kho khi bán đồng thời**: Sử dụng Database Transaction kết hợp `SELECT ... FOR UPDATE` để tránh bán âm kho khi nhiều quầy thanh toán cùng lúc.
- **Thanh toán & In hóa đơn**: Hỗ trợ giảm giá, tính tiền thối lại, lưu giá vốn tại thời điểm bán (`unit_cost`) và xuất phiếu thanh toán khổ nhiệt **80mm** (`@media print`).

### 3. Quản lý kho & Thẻ kho
- **Nhập kho & Giá vốn bình quân gia quyền**: Khi nhập hàng từ nhà cung cấp, hệ thống tự động tính lại `avg_cost`:
  $$\text{Giá vốn BQ mới} = \frac{(\text{Tồn cũ} \times \text{Giá vốn cũ}) + (\text{SL nhập} \times \text{Giá nhập})}{\text{Tồn cũ} + \text{SL nhập}}$$
- **Kiểm kho (Stocktake)**: Nhập tồn thực tế để tự động sinh phiếu điều chỉnh (`stock_adjustments`) và cập nhật tồn kho.
- **Thẻ kho (`stock_movements`)**: Theo dõi đầy đủ lịch sử biến động nhập – xuất – điều chỉnh theo từng sản phẩm.

### 4. Báo cáo Quản lý
- Thống kê **doanh thu, giá vốn, lãi gộp** theo ngày và theo từng ca làm việc.
- Thống kê **top sản phẩm bán chạy** và **cảnh báo hàng sắp hết tồn**.

---

## Phân quyền người dùng

| Vai trò (`role`) | Mô tả | Quyền hạn chính |
| :--- | :--- | :--- |
| **Quản lý (`admin`)** | Ban quản lý quầy Hội Sinh viên | Toàn quyền: xem báo cáo doanh thu/lãi gộp, quản lý quầy, nhân viên, kho và bán hàng |
| **Thu ngân (`cashier`)** | Nhân viên trực quầy bán | Mở/chốt ca, đối soát tiền mặt, bán hàng POS, lập & in hóa đơn |
| **Thủ kho (`warehouse`)** | Nhân viên phụ trách kho | Quản lý sản phẩm/danh mục, nhà cung cấp, nhập kho, kiểm kho, xem thẻ kho |

---

## Yêu cầu hệ thống

- **PHP** `>= 8.1` với các extension: `PDO`, `pdo_mysql`, `session`, `json`, `mbstring`
- **MySQL** `>= 8.0` hoặc **MariaDB** `>= 10.4` (`utf8mb4_unicode_ci`)
- **Web Server**: PHP Built-in Server (`php -S`) hoặc Apache / Nginx (XAMPP, Laragon, WAMP)
- **Frontend (CDN)**: Bootstrap `5.3.3`, Bootstrap Icons `1.11.3`, Google Fonts `Inter`

---

## Cấu trúc thư mục

```text
ltw26_doan_nhom12/
├── admin/                  # Quản trị hệ thống (chỉ admin)
│   ├── counters.php        # Quản lý quầy bán hàng
│   └── users.php           # Quản lý tài khoản & phân quyền
├── assets/
│   ├── css/style.css       # Giao diện & CSS in phiếu 80mm
│   └── favicon.svg         # Biểu tượng tab trình duyệt
├── config/
│   ├── database.php        # Kết nối PDO MySQL & đọc cấu hình cục bộ
│   └── db_local.php        # (Tùy chọn) Ghi đè thông số kết nối MySQL
├── database/
│   ├── schema.sql          # Cấu trúc 13 bảng CSDL
│   └── seed.sql            # Dữ liệu mẫu ban đầu
├── includes/
│   ├── auth.php            # Xác thực, phân quyền & CSRF protection
│   ├── functions.php       # Các hàm tiện ích dùng chung
│   ├── header.php          # Layout đầu trang & sidebar điều hướng
│   └── footer.php          # Layout chân trang
├── pos/                    # Phân hệ Bán hàng tại quầy
│   ├── index.php           # Màn hình POS
│   ├── api_search.php      # API tìm kiếm sản phẩm / mã vạch
│   ├── checkout.php        # Xử lý thanh toán & trừ kho (Transaction)
│   └── receipt.php         # Hiển thị & in hóa đơn khổ 80mm
├── reports/
│   └── index.php           # Báo cáo doanh thu, lãi gộp & cảnh báo tồn
├── shifts/                 # Quản lý ca làm việc
│   ├── index.php           # Danh sách & lịch sử ca
│   ├── open.php            # Mở ca bán hàng
│   └── close.php           # Chốt ca & đối soát tiền mặt
├── warehouse/              # Phân hệ Quản lý kho
│   ├── products.php        # Quản lý sản phẩm & danh mục
│   ├── suppliers.php       # Quản lý nhà cung cấp
│   ├── import.php          # Nhập kho & tính giá vốn bình quân
│   ├── stocktake.php       # Kiểm kho & điều chỉnh tồn
│   └── movements.php       # Tra cứu Thẻ kho
├── index.php               # Bảng điều khiển tổng quan
├── login.php               # Đăng nhập
├── logout.php              # Đăng xuất
├── setup.php               # Trình cài đặt & cấu hình CSDL qua web
├── REQUIREMENTS.md         # Tài liệu đặc tả yêu cầu hệ thống
└── README.md               # Tài liệu hướng dẫn dự án
```

---

## Hướng dẫn cài đặt

### 1. Chuẩn bị mã nguồn & chạy server
Tại thư mục gốc dự án, khởi chạy PHP built-in server (hoặc trỏ DocumentRoot của XAMPP/Laragon vào thư mục dự án):

```bash
php -S localhost:8000
```

### 2. Thiết lập cơ sở dữ liệu

**Cách 1: Cài đặt nhanh qua giao diện web (Khuyên dùng)**
1. Mở trình duyệt truy cập `http://localhost:8000/setup.php`.
2. Nhập thông tin kết nối MySQL (`host`, `port`, `user`, `password`, tên database `hsv_pos`).
3. Hệ thống sẽ tự động tạo file `config/db_local.php`, khởi tạo bảng từ `database/schema.sql` và nạp dữ liệu mẫu từ `database/seed.sql`.

**Cách 2: Cài đặt thủ công qua MySQL CLI**
1. Import lần lượt 2 file SQL:
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/seed.sql
   ```
2. Mặc định `config/database.php` kết nối tới `127.0.0.1:3306`, database `hsv_pos`, user `root`, mật khẩu rỗng (hoặc đọc từ biến môi trường `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`). Nếu cần cấu hình riêng, tạo file `config/db_local.php`:
   ```php
   <?php
   return [
       'host'   => '127.0.0.1',
       'port'   => '3306',
       'dbname' => 'hsv_pos',
       'user'   => 'root',
       'pass'   => 'MAT_KHAU_CUA_BAN',
   ];
   ```

### 3. Đăng nhập hệ thống
Truy cập `http://localhost:8000/login.php` và đăng nhập bằng một trong các tài khoản mẫu bên dưới.

---

## Tài khoản mẫu

Mật khẩu mặc định cho tất cả tài khoản mẫu là **`123456`**:

| Vai trò | Tên đăng nhập |
| :--- | :--- |
| Quản lý (`admin`) | `admin` |
| Thu ngân 1 (`cashier`) | `thungan1` |
| Thu ngân 2 (`cashier`) | `thungan2` |
| Thủ kho (`warehouse`) | `thukho` |
