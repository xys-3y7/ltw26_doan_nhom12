-- Hệ thống Quản lý Quầy bán hàng Hội Sinh viên (POS & Kho)
-- MySQL 8.0+ / MariaDB 10.4+

CREATE DATABASE IF NOT EXISTS `hsv_pos`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `hsv_pos`;

-- 1. Người dùng (Quản lý, Thu ngân, Thủ kho)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'cashier', 'warehouse') NOT NULL DEFAULT 'cashier',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Quầy bán hàng (hỗ trợ nhiều quầy bán cùng lúc)
CREATE TABLE IF NOT EXISTS `counters` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `location` VARCHAR(150) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Ca làm việc & Đối soát tiền
CREATE TABLE IF NOT EXISTS `shifts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `counter_id` INT UNSIGNED NOT NULL,
  `cashier_id` INT UNSIGNED NOT NULL,
  `opened_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `closed_at` DATETIME DEFAULT NULL,
  `opening_cash` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `expected_cash` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `actual_cash` DECIMAL(15,2) DEFAULT NULL,
  `cash_difference` DECIMAL(15,2) DEFAULT NULL,
  `note` TEXT DEFAULT NULL,
  `status` ENUM('open', 'closed') NOT NULL DEFAULT 'open',
  CONSTRAINT `fk_shifts_counter` FOREIGN KEY (`counter_id`) REFERENCES `counters`(`id`),
  CONSTRAINT `fk_shifts_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users`(`id`),
  INDEX `idx_shifts_status` (`status`),
  INDEX `idx_shifts_opened` (`opened_at`)
) ENGINE=InnoDB;

-- 4. Danh mục sản phẩm
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. Nhà cung cấp
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 6. Sản phẩm (lưu giá vốn bình quân gia quyền avg_cost & tồn kho)
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `barcode` VARCHAR(64) NOT NULL UNIQUE,
  `sku` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(180) NOT NULL,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `unit` VARCHAR(30) NOT NULL DEFAULT 'Cái',
  `selling_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `avg_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `stock_qty` INT NOT NULL DEFAULT 0,
  `min_stock` INT NOT NULL DEFAULT 5,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
  INDEX `idx_products_name` (`name`)
) ENGINE=InnoDB;

-- 7. Hóa đơn bán hàng tại quầy
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `invoice_code` VARCHAR(40) NOT NULL UNIQUE,
  `shift_id` INT UNSIGNED NOT NULL,
  `counter_id` INT UNSIGNED NOT NULL,
  `cashier_id` INT UNSIGNED NOT NULL,
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `final_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `total_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('cash', 'transfer', 'card') NOT NULL DEFAULT 'cash',
  `amount_received` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `change_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_invoices_shift` FOREIGN KEY (`shift_id`) REFERENCES `shifts`(`id`),
  CONSTRAINT `fk_invoices_counter` FOREIGN KEY (`counter_id`) REFERENCES `counters`(`id`),
  CONSTRAINT `fk_invoices_cashier` FOREIGN KEY (`cashier_id`) REFERENCES `users`(`id`),
  INDEX `idx_invoices_created` (`created_at`),
  INDEX `idx_invoices_shift` (`shift_id`)
) ENGINE=InnoDB;

-- 8. Chi tiết hóa đơn (lưu unit_cost tại thời điểm bán để tính lãi gộp chính xác)
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `invoice_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `qty` INT NOT NULL,
  `unit_price` DECIMAL(15,2) NOT NULL,
  `unit_cost` DECIMAL(15,2) NOT NULL,
  `line_total` DECIMAL(15,2) NOT NULL,
  `line_cost` DECIMAL(15,2) NOT NULL,
  CONSTRAINT `fk_inv_items_invoice` FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inv_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB;

-- 9. Phiếu nhập kho từ nhà cung cấp
CREATE TABLE IF NOT EXISTS `stock_receipts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `receipt_code` VARCHAR(40) NOT NULL UNIQUE,
  `supplier_id` INT UNSIGNED DEFAULT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  `note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_receipts_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_receipts_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

-- 10. Chi tiết phiếu nhập kho
CREATE TABLE IF NOT EXISTS `stock_receipt_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `receipt_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `qty` INT NOT NULL,
  `import_price` DECIMAL(15,2) NOT NULL,
  `line_total` DECIMAL(15,2) NOT NULL,
  CONSTRAINT `fk_rec_items_receipt` FOREIGN KEY (`receipt_id`) REFERENCES `stock_receipts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rec_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB;

-- 11. Phiếu kiểm kho / điều chỉnh tồn kho
CREATE TABLE IF NOT EXISTS `stock_adjustments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `adjustment_code` VARCHAR(40) NOT NULL UNIQUE,
  `user_id` INT UNSIGNED NOT NULL,
  `reason` VARCHAR(150) NOT NULL,
  `note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_adj_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`)
) ENGINE=InnoDB;

-- 12. Chi tiết kiểm kho
CREATE TABLE IF NOT EXISTS `stock_adjustment_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `adjustment_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `system_qty` INT NOT NULL,
  `actual_qty` INT NOT NULL,
  `diff_qty` INT NOT NULL,
  `unit_cost` DECIMAL(15,2) NOT NULL,
  CONSTRAINT `fk_adj_items_adj` FOREIGN KEY (`adjustment_id`) REFERENCES `stock_adjustments`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_adj_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`)
) ENGINE=InnoDB;

-- 13. Thẻ kho (Lịch sử biến động tồn kho & giá vốn bình quân)
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT UNSIGNED NOT NULL,
  `type` ENUM('import', 'sale', 'adjust_in', 'adjust_out') NOT NULL,
  `ref_code` VARCHAR(40) NOT NULL,
  `qty_change` INT NOT NULL,
  `qty_after` INT NOT NULL,
  `unit_cost` DECIMAL(15,2) NOT NULL,
  `avg_cost_after` DECIMAL(15,2) NOT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_movements_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
  CONSTRAINT `fk_movements_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`),
  INDEX `idx_movements_product` (`product_id`, `created_at`)
) ENGINE=InnoDB;
