# Tài liệu Yêu cầu Hệ thống (Requirements)
**Đề tài:** Hệ thống Quầy bán hàng của Hội Sinh viên: Bán tại quầy (POS) và Quản lý kho

---

## 1. Yêu cầu môi trường & Kỹ thuật (System Requirements)
- **Ngôn ngữ lập trình:** PHP `>= 8.1` (đã kiểm thử trên PHP `8.4.24`)
- **PHP Extensions bắt buộc:**
  - `PDO`
  - `pdo_mysql`
  - `session`
  - `json`
  - `mbstring`
- **Cơ sở dữ liệu:** MySQL `>= 8.0` hoặc MariaDB `>= 10.4` (bảng mã `utf8mb4_unicode_ci`)
- **Web Server:**
  - PHP Built-in Server (`php -S localhost:8000`) cho môi trường phát triển/demo, hoặc
  - Apache / Nginx (XAMPP, Laragon, WAMP) cho môi trường triển khai
- **Trình duyệt hỗ trợ:** Chrome, Edge, Firefox phiên bản hiện đại (có hỗ trợ CSS Grid/Flexbox, Fetch/JS ES6, và `window.print()` để in phiếu khổ 80mm).
- **Thư viện giao diện (CDN):**
  - Bootstrap `5.3.3`
  - Bootstrap Icons `1.11.3`
  - Google Fonts `Inter`

---

## 2. Phân quyền người dùng (User Roles)
| Vai trò (`role`) | Mô tả | Quyền hạn chính |
| :--- | :--- | :--- |
| **Quản lý (`admin`)** | Ban quản lý quầy Hội Sinh viên | Toàn quyền: xem báo cáo doanh thu/lãi gộp, quản lý quầy, nhân viên, kho và bán hàng |
| **Thu ngân (`cashier`)** | Nhân viên trực quầy bán | Mở/chốt ca, đối soát tiền mặt, quét mã vạch bán hàng, lập & in hóa đơn |
| **Thủ kho (`warehouse`)** | Nhân viên phụ trách kho | Quản lý sản phẩm/danh mục, nhà cung cấp, nhập kho, kiểm kho, xem thẻ kho |

---

## 3. Yêu cầu chức năng (Functional Requirements)

### FR-01: Quản lý nhiều quầy bán cùng lúc
- Cho phép tạo và bật/tắt nhiều quầy bán hàng (`counters`, ví dụ: `Q01`, `Q02`, `Q03`).
- Nhiều thu ngân có thể mở ca và bán hàng song song trên các quầy khác nhau cùng một thời điểm.
- Hệ thống khóa quầy đang có ca mở để tránh 2 thu ngân mở trùng 1 quầy.

### FR-02: Mở – Chốt ca & Đối soát tiền
- **Mở ca:** Thu ngân chọn quầy đang trống và nhập số tiền mặt đầu ca (`opening_cash`).
- **Chốt ca:** Hệ thống tự tổng hợp doanh thu theo phương thức thanh toán (`Tiền mặt`, `Chuyển khoản`, `Thẻ/QR`) và tính tiền mặt lý thuyết phải có trong két:
  $$\text{Tiền mặt lý thuyết} = \text{Tiền đầu ca} + \text{Doanh thu tiền mặt}$$
- Thu ngân nhập tiền thực kiểm (`actual_cash`) và ghi chú; hệ thống lưu lại chênh lệch (`cash_difference = actual_cash - expected_cash`).

### FR-03: Bán hàng tại quầy (POS) & In phiếu
- Yêu cầu thu ngân phải có ca đang mở mới được lập hóa đơn.
- Hỗ trợ quét mã vạch (nhấn Enter tự động thêm vào giỏ), tìm kiếm nhanh theo tên hoặc mã SKU, lọc theo danh mục.
- Kiểm tra tồn kho an toàn bằng Transaction (`SELECT ... FOR UPDATE`) để tránh bán âm kho khi nhiều quầy bán đồng thời.
- Hỗ trợ giảm giá, tính tiền thối lại cho thanh toán tiền mặt, lưu `unit_cost` tại thời điểm bán để tính lãi gộp chính xác.
- Xuất phiếu thanh toán định dạng máy in nhiệt 80mm (`@media print`).

### FR-04: Nhập kho & Giá vốn bình quân gia quyền
- Thủ kho lập phiếu nhập hàng từ nhà cung cấp (`stock_receipts`).
- Mỗi lần nhập kho, hệ thống tự động tính lại **Giá vốn bình quân gia quyền** (`avg_cost`) của sản phẩm:
  $$\text{Giá vốn BQ mới} = \frac{(\text{Tồn cũ} \times \text{Giá vốn cũ}) + (\text{SL nhập} \times \text{Giá nhập})}{\text{Tồn cũ} + \text{SL nhập}}$$
- Ghi nhận lịch sử biến động vào bảng **Thẻ kho** (`stock_movements`).

### FR-05: Kiểm kho & Điều chỉnh tồn kho
- Thủ kho nhập số lượng thực tế kiểm đếm (`actual_qty`) cho các mặt hàng.
- Hệ thống tự phát hiện các mặt hàng có chênh lệch, tạo phiếu kiểm kho (`stock_adjustments`), cập nhật lại `stock_qty` và ghi Thẻ kho (`adjust_in` / `adjust_out`).

### FR-06: Báo cáo Quản lý
- Thống kê **Doanh thu**, **Giá vốn**, **Lãi gộp** (`Doanh thu - Giá vốn`) và **Tỷ suất lãi gộp (%)** theo khoảng ngày tùy chọn.
- Xem chi tiết doanh thu & lãi gộp **theo ngày** và **theo từng ca làm việc**.
- Thống kê Top sản phẩm bán chạy và cảnh báo sản phẩm sắp hết hàng (`stock_qty <= min_stock`).

---

## 4. Yêu cầu phi chức năng (Non-Functional Requirements)
- **Bảo mật:**
  - Mật khẩu lưu bằng `password_hash(..., PASSWORD_BCRYPT)`.
  - Sử dụng PDO Prepared Statements chống SQL Injection.
  - Chống XSS bằng `htmlspecialchars()` (`e()`), bảo vệ form POST bằng CSRF Token (`csrf_verify()`).
- **Toàn vẹn dữ liệu:** Mọi thao tác lập hóa đơn, nhập kho, kiểm kho và mở ca đều thực hiện trong MySQL Transaction (`InnoDB`).
- **Ngôn ngữ & Mã hóa:** Hỗ trợ đầy đủ tiếng Việt chuẩn UTF-8 (`utf8mb4`).
