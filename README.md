# Hệ thống Quầy bán hàng Hội Sinh viên (HSV POS)

![PHP](https://img.shields.io/badge/PHP-%3E%3D%208.1-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-%3E%3D%208.0-4479A1?logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3.3-7952B3?logo=bootstrap&logoColor=white)
![Languages](https://img.shields.io/badge/i18n-VI%20%7C%20TH%20%7C%20EN%20%7C%20LO-10B981)

Ứng dụng web **Bán tại quầy (POS) & Quản lý Kho** xây dựng bằng **PHP 8+ & MySQL (PDO)**, phục vụ nghiệp vụ bán hàng và quản lý kho cho quầy tạp hóa – văn phòng phẩm của Hội Sinh viên hoặc căng tin ký túc xá.

---

## Mục lục

1. [Tính năng & Nghiệp vụ chi tiết](#tính-năng--nghiệp-vụ-chi-tiết)
2. [Hỗ trợ đa ngôn ngữ (i18n)](#hỗ-trợ-đa-ngôn-ngữ-i18n)
3. [Phân quyền người dùng](#phân-quyền-người-dùng)
4. [Cơ sở dữ liệu (13 bảng)](#cơ-sở-dữ-liệu-13-bảng)
5. [Yêu cầu hệ thống & Công nghệ](#yêu-cầu-hệ-thống--công-nghệ)
6. [Cấu trúc thư mục](#cấu-trúc-thư-mục)
7. [Hướng dẫn cài đặt & vận hành](#hướng-dẫn-cài-đặt--vận-hành)
8. [Bảo mật & Toàn vẹn dữ liệu](#bảo-mật--toàn-vẹn-dữ-liệu)
9. [Tài khoản mẫu](#tài-khoản-mẫu)

---

## Tính năng & Nghiệp vụ chi tiết

### 1. Quản lý nhiều quầy & Ca làm việc (`shifts/`, `admin/counters.php`)
- **Bán hàng song song nhiều quầy**: Hỗ trợ tạo và bật/tắt nhiều quầy bán (`Q01`, `Q02`, `Q03`...). Nhiều thu ngân có thể mở ca và lập hóa đơn đồng thời trên các quầy khác nhau.
- **Khóa quầy đang trực ca**: Khi mở ca (`shifts/open.php`), hệ thống kiểm tra bằng Transaction (`SELECT ... FOR UPDATE`) để ngăn 2 thu ngân mở trùng 1 quầy.
- **Mở – Chốt ca & Đối soát tiền mặt (`shifts/close.php`)**:
  - Thu ngân nhập tiền mặt đầu ca (`opening_cash`).
  - Khi chốt ca, hệ thống tự động tổng hợp doanh thu theo từng phương thức thanh toán (`Tiền mặt`, `Chuyển khoản`, `Thẻ / QR`) và tính tiền mặt lý thuyết phải có trong két:
    $$\text{Tiền mặt lý thuyết} = \text{Tiền đầu ca} + \text{Doanh thu tiền mặt}$$
  - Thu ngân nhập tiền thực kiểm (`actual_cash`) và ghi chú; hệ thống lưu lại chênh lệch:
    $$\text{Chênh lệch} = \text{Tiền thực kiểm} - \text{Tiền mặt lý thuyết}$$

### 2. Bán hàng tại quầy (POS) & In phiếu (`pos/`)
- **Bắt buộc mở ca**: Thu ngân phải có ca đang mở mới được phép lập hóa đơn.
- **Quét mã vạch & Tìm kiếm nhanh**:
  - Quét barcode (hoặc gõ đúng mã vạch/SKU và nhấn `Enter`) để thêm sản phẩm trực tiếp vào giỏ hàng.
  - Tìm kiếm tức thì theo tên sản phẩm, mã SKU, barcode và lọc theo danh mục.
- **Kiểm soát tồn kho đồng thời (`pos/checkout.php`)**: Sử dụng MySQL Transaction kết hợp khóa dòng `SELECT ... FOR UPDATE` trên bảng `products` trước khi trừ kho, đảm bảo không bán âm kho khi nhiều quầy thanh toán cùng lúc.
- **Tính tiền & Lưu giá vốn lịch sử**: Hỗ trợ giảm giá, tính tiền thối lại cho thanh toán tiền mặt, đồng thời lưu `unit_cost` tại thời điểm bán vào `invoice_items` để phục vụ tính lãi gộp chính xác.
- **In phiếu thanh toán (`pos/receipt.php`)**: Hỗ trợ xuất hóa đơn định dạng máy in nhiệt khổ **80mm** thông qua `@media print`.

### 3. Quản lý kho & Thẻ kho (`warehouse/`)
- **Danh mục & Sản phẩm (`warehouse/products.php`)**: Thêm/sửa sản phẩm (Barcode, SKU, đơn vị tính, giá bán, tồn tối thiểu, trạng thái kinh doanh) và thêm nhanh danh mục.
- **Nhà cung cấp (`warehouse/suppliers.php`)**: Lưu trữ thông tin nhà cung cấp (tên, số điện thoại, địa chỉ).
- **Nhập kho & Giá vốn bình quân gia quyền (`warehouse/import.php`)**:
  - Lập phiếu nhập kho (`PN...`) từ nhà cung cấp hoặc nhập lẻ.
  - Tự động tính lại giá vốn bình quân gia quyền (`avg_cost`) ngay trong Transaction:
    $$\text{Giá vốn BQ mới} = \frac{(\text{Tồn cũ} \times \text{Giá vốn cũ}) + (\text{SL nhập} \times \text{Giá nhập})}{\text{Tồn cũ} + \text{SL nhập}}$$
- **Kiểm kho (`warehouse/stocktake.php`)**: Nhập số lượng tồn thực tế; hệ thống tự động lọc các mặt hàng có chênh lệch để sinh phiếu điều chỉnh (`KK...`) và cập nhật lại `stock_qty`.
- **Thẻ kho (`warehouse/movements.php`)**: Ghi nhận và tra cứu toàn bộ lịch sử biến động tồn kho (`import`, `sale`, `adjust_in`, `adjust_out`), kèm số lượng thay đổi, tồn sau giao dịch và giá vốn bình quân sau giao dịch.

### 4. Bảng điều khiển & Báo cáo Quản lý (`index.php`, `reports/index.php`)
- **Dashboard (`index.php`)**: Hiển thị doanh thu, giá vốn, lãi gộp và biên lãi trong ngày, danh sách quầy đang mở ca, cảnh báo sản phẩm sắp hết tồn (`stock_qty <= min_stock`), và các hóa đơn gần đây.
- **Báo cáo (`reports/index.php`)**: Lọc theo khoảng ngày (`from` – `to`) để xem:
  - Tổng doanh thu, tổng giá vốn, tổng lãi gộp và tỷ suất lãi gộp ($\frac{\text{Lãi gộp}}{\text{Doanh thu}} \times 100\%$).
  - Bảng phân tích **theo ngày** và **theo từng ca làm việc**.
  - **Top 15 sản phẩm bán chạy** kèm doanh thu, giá vốn và lãi gộp từng mặt hàng.

---

## Hỗ trợ đa ngôn ngữ (i18n)

Hệ thống tích hợp bộ chuyển đổi ngôn ngữ trực tiếp trên giao diện (**4 ngôn ngữ**):

| Mã ngôn ngữ | Tên hiển thị | File từ điển |
| :---: | :--- | :--- |
| `vi` | Tiếng Việt *(Mặc định)* | `includes/lang/vi.php` |
| `th` | ภาษาไทย (Tiếng Thái) | `includes/lang/th.php` |
| `en` | English (Tiếng Anh) | `includes/lang/en.php` |
| `lo` | ພາສາລາວ (Tiếng Lào) | `includes/lang/lo.php` |

- **Cách chuyển đổi**: Chọn ngôn ngữ ở góc phải thanh Topbar (sau khi đăng nhập) hoặc thanh chọn `VI | TH | EN | LO` trên trang `login.php` và `setup.php` (hoặc truyền tham số `?lang=th`).
- **Lưu trữ lựa chọn**: Ngôn ngữ được lưu đồng thời trong `$_SESSION['lang']` và Cookie `hsv_lang` (hạn 30 ngày), tự động giữ nguyên lựa chọn khi tải lại trang hoặc đăng nhập lại.
- **Font hiển thị**: Tải sẵn Google Fonts `Inter`, `Noto Sans Thai` và `Noto Sans Lao` để hiển thị rõ nét cả 4 bộ chữ.

---

## Phân quyền người dùng

| Vai trò (`role`) | Mô tả | Quyền truy cập các phân hệ |
| :--- | :--- | :--- |
| **Quản lý (`admin`)** | Ban quản lý quầy Hội Sinh viên | Toàn quyền: Dashboard, POS, Ca làm việc, Kho hàng, Báo cáo doanh thu/lãi gộp, Quản lý quầy & Nhân viên |
| **Thu ngân (`cashier`)** | Nhân viên trực quầy bán | Dashboard, Mở/Chốt ca & Đối soát tiền (`shifts/*`), Bán hàng & In phiếu (`pos/*`) |
| **Thủ kho (`warehouse`)** | Nhân viên phụ trách kho | Dashboard, Sản phẩm/Danh mục, Nhà cung cấp, Nhập kho, Kiểm kho, Thẻ kho (`warehouse/*`) |

---

## Cơ sở dữ liệu (13 bảng)

Định nghĩa tại `database/schema.sql` (chuẩn `utf8mb4_unicode_ci`, InnoDB):

1. `users`: Tài khoản nhân viên, mật khẩu băm (`password_hash`), vai trò (`admin`, `cashier`, `warehouse`) và trạng thái khóa/mở.
2. `counters`: Danh sách quầy bán hàng (`code`, `name`, `location`, `is_active`).
3. `shifts`: Ca làm việc theo quầy (`opening_cash`, `expected_cash`, `actual_cash`, `cash_difference`, `status`).
4. `categories`: Danh mục sản phẩm.
5. `suppliers`: Danh sách nhà cung cấp.
6. `products`: Thông tin sản phẩm (`barcode`, `sku`, `selling_price`, `avg_cost`, `stock_qty`, `min_stock`).
7. `invoices`: Hóa đơn bán hàng (`HD...`), tổng tiền, giảm giá, thành tiền, tổng giá vốn, phương thức thanh toán, tiền khách đưa/thối lại.
8. `invoice_items`: Chi tiết từng dòng hóa đơn kèm `unit_price` và `unit_cost` tại thời điểm bán.
9. `stock_receipts`: Phiếu nhập kho (`PN...`) gắn với nhà cung cấp và người nhập.
10. `stock_receipt_items`: Chi tiết sản phẩm, số lượng và đơn giá nhập của phiếu nhập.
11. `stock_adjustments`: Phiếu kiểm kho / điều chỉnh tồn (`KK...`) kèm lý do và ghi chú.
12. `stock_adjustment_items`: Chi tiết tồn hệ thống, tồn thực tế và chênh lệch từng sản phẩm khi kiểm kho.
13. `stock_movements`: Thẻ kho ghi lại mọi biến động nhập – xuất – điều chỉnh (`import`, `sale`, `adjust_in`, `adjust_out`).

---

## Yêu cầu hệ thống & Công nghệ

- **Backend**: PHP `>= 8.1` (khuyên dùng PHP 8.2+) với các extension:
  - `PDO`, `pdo_mysql`, `session`, `json`, `mbstring`
- **Database**: MySQL `>= 8.0` hoặc MariaDB `>= 10.4` (`utf8mb4_unicode_ci`)
- **Web Server**: PHP Built-in Server (`php -S`), Apache hoặc Nginx (XAMPP, Laragon, WAMP)
- **Frontend**: Bootstrap `5.3.3`, Bootstrap Icons `1.11.3`, Google Fonts (`Inter`, `Noto Sans Thai`, `Noto Sans Lao`), Vanilla JS (ES6)

---

## Cấu trúc thư mục

```text
ltw26_doan_nhom12/
├── admin/                      # Phân hệ quản trị (chỉ admin)
│   ├── counters.php            # Quản lý quầy bán hàng
│   └── users.php               # Quản lý tài khoản & phân quyền
├── assets/
│   ├── css/style.css           # Giao diện dashboard, POS & CSS in nhiệt 80mm
│   └── favicon.svg             # Biểu tượng tab trình duyệt
├── config/
│   ├── database.php            # Kết nối PDO MySQL & đọc cấu hình cục bộ / env
│   └── db_local.php            # (Tùy chọn) Ghi đè thông số kết nối MySQL cục bộ
├── database/
│   ├── schema.sql              # Cấu trúc 13 bảng CSDL
│   └── seed.sql                # Dữ liệu mẫu (tài khoản, quầy, danh mục, sản phẩm)
├── includes/
│   ├── lang/                   # Bộ từ điển đa ngôn ngữ (385 keys/ngôn ngữ)
│   │   ├── vi.php              # Tiếng Việt
│   │   ├── th.php              # ภาษาไทย
│   │   ├── en.php              # English
│   │   └── lo.php              # ພາສາລາວ
│   ├── auth.php                # Xác thực đăng nhập, kiểm tra vai trò & ca đang mở
│   ├── functions.php           # Format tiền tệ, CSRF, flash message, tính giá vốn BQ
│   ├── lang.php                # Xử lý đa ngôn ngữ (Session/Cookie, t(), te())
│   ├── header.php              # Layout đầu trang, sidebar, topbar & menu chọn ngôn ngữ
│   └── footer.php              # Layout chân trang & Bootstrap JS
├── pos/                        # Phân hệ Bán hàng tại quầy
│   ├── index.php               # Màn hình POS (quét mã vạch, giỏ hàng, thanh toán)
│   ├── api_search.php          # API JSON tìm kiếm sản phẩm / mã vạch
│   ├── checkout.php            # Xử lý thanh toán & trừ kho an toàn (Transaction)
│   └── receipt.php             # Hiển thị & in hóa đơn khổ 80mm
├── reports/
│   └── index.php               # Báo cáo doanh thu, giá vốn, lãi gộp & top bán chạy
├── shifts/                     # Phân hệ Ca làm việc
│   ├── index.php               # Danh sách ca & lịch sử đối soát tiền
│   ├── open.php                # Mở ca & nhập tiền mặt đầu ca
│   └── close.php               # Chốt ca & đối soát tiền thực kiểm
├── warehouse/                  # Phân hệ Quản lý kho
│   ├── products.php            # Quản lý sản phẩm & danh mục
│   ├── suppliers.php           # Quản lý nhà cung cấp
│   ├── import.php              # Nhập kho & tự động cập nhật giá vốn bình quân
│   ├── stocktake.php           # Kiểm kho & điều chỉnh tồn
│   └── movements.php           # Tra cứu Thẻ kho
├── index.php                   # Bảng điều khiển tổng quan
├── login.php                   # Trang đăng nhập (+ bộ chọn ngôn ngữ)
├── logout.php                  # Đăng xuất
├── setup.php                   # Trình cài đặt & cấu hình CSDL qua web
├── REQUIREMENTS.md             # Tài liệu đặc tả yêu cầu hệ thống
└── README.md                   # Tài liệu hướng dẫn dự án
```

---

## Hướng dẫn cài đặt & vận hành

### Bước 1: Khởi chạy Web Server
Tại thư mục gốc dự án (`ltw26_doan_nhom12`), chạy PHP built-in server:

```bash
php -S localhost:8000
```
*(Hoặc đặt dự án vào thư mục `htdocs`/`www` của XAMPP/Laragon và trỏ VirtualHost/DocumentRoot về thư mục gốc).*

### Bước 2: Thiết lập Cơ sở dữ liệu

#### Cách 1: Cài đặt nhanh qua giao diện web (Khuyên dùng)
1. Truy cập `http://localhost:8000/setup.php`.
2. Điền thông tin kết nối MySQL (`Host`, `Port`, `Tên Database`, `Username`, `Password`).
3. Giữ tích chọn **Tự động tạo bảng & nạp dữ liệu mẫu** rồi nhấn **Lưu & Cài đặt**.
4. Hệ thống sẽ tự động ghi file `config/db_local.php`, tạo 13 bảng từ `database/schema.sql` và nạp dữ liệu mẫu từ `database/seed.sql`.

#### Cách 2: Cài đặt thủ công qua MySQL CLI
1. Import 2 file SQL theo thứ tự:
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p < database/seed.sql
   ```
2. Mặc định `config/database.php` dùng `127.0.0.1:3306`, database `hsv_pos`, user `root`, mật khẩu rỗng (hoặc đọc các biến môi trường `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`). Nếu thông số khác, tạo file `config/db_local.php`:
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

### Bước 3: Sử dụng hệ thống
1. Mở trình duyệt tại `http://localhost:8000/login.php`.
2. Chọn ngôn ngữ mong muốn (`VI`, `TH`, `EN`, `LO`) và đăng nhập.
3. Với thu ngân: vào **Ca & Đối soát tiền** để **Mở ca**, sau đó vào **Màn hình POS** để bán hàng và in phiếu.

---

## Bảo mật & Toàn vẹn dữ liệu

- **Chống SQL Injection**: Toàn bộ truy vấn sử dụng **PDO Prepared Statements** (`ATTR_EMULATE_PREPARES => false`).
- **Chống CSRF**: Mọi form `POST` đều kèm `csrf_field()` và kiểm tra bằng `hash_equals` trong `csrf_verify()`.
- **Chống XSS**: Mọi dữ liệu xuất ra HTML đều đi qua hàm `e()` (`htmlspecialchars` chuẩn `UTF-8`).
- **Bảo mật mật khẩu**: Băm mật khẩu bằng `PASSWORD_BCRYPT` (`password_hash` / `password_verify`) và tái tạo Session ID khi đăng nhập (`session_regenerate_id(true)`).
- **Toàn vẹn giao dịch**: Các thao tác nhạy cảm (mở ca, thanh toán POS, nhập kho, kiểm kho) đều bọc trong **Database Transaction** với khóa dòng `FOR UPDATE`.

---

## Tài khoản mẫu

Mật khẩu mặc định cho tất cả tài khoản mẫu trong `database/seed.sql` là **`123456`**:

| Vai trò | Tên đăng nhập | Họ tên mẫu |
| :--- | :--- | :--- |
| Quản lý (`admin`) | `admin` | Quản lý Hội Sinh viên |
| Thu ngân 1 (`cashier`) | `thungan1` | Nguyễn Thu Ngân 1 |
| Thu ngân 2 (`cashier`) | `thungan2` | Trần Thu Ngân 2 |
| Thủ kho (`warehouse`) | `thukho` | Lê Thủ Kho |
