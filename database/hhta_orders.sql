-- ============================================================
-- BẢNG ĐƠN HÀNG CHO WEBSITE HHT
-- Import một lần vào database hhta bằng phpMyAdmin.
-- Không xóa dữ liệu sản phẩm hay người dùng.
-- ============================================================

SET NAMES utf8mb4;

USE `hhta`;

CREATE TABLE IF NOT EXISTS `orders` (
    `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_code`         VARCHAR(30) NOT NULL,
    `user_id`            INT UNSIGNED NULL,
    `customer_name`      VARCHAR(150) NOT NULL,
    `phone`              VARCHAR(30) NOT NULL,
    `email`              VARCHAR(150) NOT NULL DEFAULT '',
    `address`            VARCHAR(500) NOT NULL,
    `note`               TEXT NULL,
    `fulfillment_method` VARCHAR(20) NOT NULL DEFAULT 'delivery',
    `payment_method`     VARCHAR(80) NOT NULL DEFAULT 'COD',
    `shipping_method`    VARCHAR(50) NOT NULL DEFAULT 'standard',
    `shipping_fee`       BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `discount`           BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `voucher`            VARCHAR(50) NOT NULL DEFAULT '',
    `subtotal`           BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `total`              BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `items`              JSON NOT NULL,
    `status`             VARCHAR(30) NOT NULL DEFAULT 'pending',
    `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_code` (`order_code`),
    KEY `idx_orders_user` (`user_id`),
    KEY `idx_orders_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
