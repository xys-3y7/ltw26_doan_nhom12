# Hệ thống Quầy bán hàng Hội Sinh viên (POS & Quản lý Kho)

Ứng dụng web **PHP 8+ & MySQL** phục vụ nghiệp vụ bán hàng tại quầy (POS) và quản lý kho cho quầy tạp hóa – văn phòng phẩm của Hội Sinh viên hoặc căng tin ký túc xá.

## Tính năng chính
- **Nhiều quầy bán cùng lúc**: Hỗ trợ mở nhiều quầy song song (`Q01`, `Q02`, `Q03`...), khóa quầy đang có thu ngân trực ca.
- **Mở – Chốt ca & Đối soát tiền**: Nhập tiền đầu ca, tự động tính tiền mặt lý thuyết (`đầu ca + doanh thu tiền mặt`), đối soát tiền thực kiểm và ghi nhận chênh lệch.
- **Bán hàng tại quầy (POS)**: Quét mã vạch (nhấn Enter tự thêm vào giỏ), tìm nhanh theo tên/SKU, lọc danh mục, tính tiền thối lại, lập hóa đơn và **in phiếu thanh toán** (khổ 80mm).
- **Nhập kho & Giá vốn bình quân gia quyền**: Thủ kho nhập hàng từ nhà cung cấp, hệ thống tự động tính lại `avg_cost` theo công thức bình quân gia quyền và ghi nhận **Thẻ kho** (`stock_movements`).
- **Kiểm kho**: Nhập tồn thực tế để tự động tạo phiếu điều chỉnh và cập nhật tồn kho.
- **Báo cáo Quản lý**: Xem doanh thu, giá vốn, **lãi gộp theo ngày**, **theo ca làm việc**, top sản phẩm bán chạy và cảnh báo hàng sắp hết.

## Hướng dẫn cài đặt

### 1. Tạo cơ sở dữ liệu MySQL
Import 2 file SQL theo thứ tự:
1. `database/schema.sql`
2. `database/seed.sql`

Ví dụ với MySQL CLI:
```bash
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seed.sql
```

### 2. Cấu hình kết nối MySQL
Mặc định `config/database.php` kết nối tới `127.0.0.1:3306`, database `hsv_pos`, user `root`, password rỗng.
Nếu MySQL của bạn có mật khẩu hoặc thông số khác, tạo file `config/db_local.php`:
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

### 3. Chạy ứng dụng
Chạy bằng PHP built-in server tại thư mục gốc dự án:
```bash
php -S localhost:8000
```
Sau đó mở trình duyệt tại `http://localhost:8000/login.php`.

## Tài khoản mẫu (Mật khẩu: `123456`)
- **Quản lý**: `admin`
- **Thu ngân 1**: `thungan1`
- **Thu ngân 2**: `thungan2`
- **Thủ kho**: `thukho`

# ltw26_doan_nhom12
