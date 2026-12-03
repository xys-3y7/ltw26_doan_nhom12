USE `hsv_pos`;

-- Mật khẩu mặc định cho tất cả tài khoản mẫu là: 123456
-- Hash bcrypt tương ứng với "123456"
INSERT IGNORE INTO `users` (`id`, `username`, `password_hash`, `full_name`, `role`, `is_active`) VALUES
(1, 'admin', '$2y$12$SOmiKfsfaoe/EhNdb7rFfulXGFwHhVo6XWtLdI5VPosAElFxi6yd2', 'Nguyễn Văn Quản Lý', 'admin', 1),
(2, 'thungan1', '$2y$12$SOmiKfsfaoe/EhNdb7rFfulXGFwHhVo6XWtLdI5VPosAElFxi6yd2', 'Trần Thị Thu Ngân 1', 'cashier', 1),
(3, 'thungan2', '$2y$12$SOmiKfsfaoe/EhNdb7rFfulXGFwHhVo6XWtLdI5VPosAElFxi6yd2', 'Lê Minh Thu Ngân 2', 'cashier', 1),
(4, 'thukho', '$2y$12$SOmiKfsfaoe/EhNdb7rFfulXGFwHhVo6XWtLdI5VPosAElFxi6yd2', 'Phạm Hoàng Thủ Kho', 'warehouse', 1);

INSERT IGNORE INTO `counters` (`id`, `code`, `name`, `location`, `is_active`) VALUES
(1, 'Q01', 'Quầy 01 - Sảnh chính', 'Tầng 1 - Nhà Văn hóa SV', 1),
(2, 'Q02', 'Quầy 02 - Căng tin KTX', 'Khu A - Ký túc xá', 1),
(3, 'Q03', 'Quầy 03 - Văn phòng phẩm', 'Cạnh phòng Hội Sinh viên', 1);

INSERT IGNORE INTO `categories` (`id`, `name`) VALUES
(1, 'Nước giải khát'),
(2, 'Bánh kẹo & Đồ ăn nhanh'),
(3, 'Văn phòng phẩm'),
(4, 'Đồ dùng cá nhân');

INSERT IGNORE INTO `suppliers` (`id`, `name`, `phone`, `address`) VALUES
(1, 'NPP Nước Giải Khát Sài Gòn', '0901234567', 'Quận 10, TP.HCM'),
(2, 'Công ty VPP Thiên Long', '0907654321', 'Bình Tân, TP.HCM'),
(3, 'NPP Tạp Hóa Sinh Viên', '0912345678', 'Thủ Đức, TP.HCM');

INSERT IGNORE INTO `products` (`id`, `barcode`, `sku`, `name`, `category_id`, `unit`, `selling_price`, `avg_cost`, `stock_qty`, `min_stock`) VALUES
(1, '8934588012112', 'NGK001', 'Nước suối Aquafina 500ml', 1, 'Chai', 5000, 3200, 120, 20),
(2, '8934588063053', 'NGK002', 'Trà xanh Không Độ 455ml', 1, 'Chai', 10000, 7200, 80, 15),
(3, '8935049500155', 'NGK003', 'Cà phê sữa Highlands lon 235ml', 1, 'Lon', 15000, 11000, 60, 12),
(4, '8934673100123', 'BAN001', 'Bánh mì tươi Kinh Đô 60g', 2, 'Gói', 8000, 5500, 45, 10),
(5, '8934563138165', 'BAN002', 'Mì ly Hảo Hảo tôm chua cay', 2, 'Ly', 10000, 7000, 90, 20),
(6, '8935001801012', 'VPP001', 'Bút bi Thiên Long TL-027 (Xanh)', 3, 'Cây', 5000, 3100, 150, 30),
(7, '8935001802057', 'VPP002', 'Tập vở Campus 200 trang', 3, 'Cuốn', 16000, 11500, 70, 15),
(8, '8935001803092', 'VPP003', 'Bìa nút đựng tài liệu A4', 3, 'Cái', 6000, 3500, 100, 20),
(9, '8934868123456', 'DDC001', 'Khăn giấy ướt bỏ túi 10 tờ', 4, 'Gói', 6000, 3800, 55, 10),
(10, '8936012345678', 'DDC002', 'Khẩu trang y tế 4 lớp (Hộp 50 cái)', 4, 'Hộp', 25000, 17500, 4, 10);
