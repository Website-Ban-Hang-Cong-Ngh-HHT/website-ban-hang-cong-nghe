-- ============================================================
-- FILE TỔNG HỢP: TẠO 3 BẢNG SẢN PHẨM + NẠP 9 SẢN PHẨM MẪU
-- Dùng để import trực tiếp vào phpMyAdmin (chọn database hhta).
-- Gồm: products, product_colors, product_variants
-- Không đụng tới bảng users.
-- ============================================================
-- ============================================================
-- CƠ SỞ DỮ LIỆU SẢN PHẨM CHO WEBSITE HHT
-- File tổng hợp: tạo 3 bảng và nạp luôn 9 sản phẩm mẫu.
-- LƯU Ý: File này xóa và tạo lại 3 bảng sản phẩm (không xóa bảng users).
-- ============================================================

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `hhta`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `hhta`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `product_variants`;
DROP TABLE IF EXISTS `product_colors`;
DROP TABLE IF EXISTS `products`;
SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. Bảng sản phẩm: mỗi dòng là 1 model (iPhone 15, MacBook Pro...)
-- ------------------------------------------------------------
CREATE TABLE `products` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`           VARCHAR(150) NOT NULL,
    `brand`          VARCHAR(80)  NOT NULL DEFAULT '',
    `category`       VARCHAR(50)  NOT NULL DEFAULT 'phone',
    `color`          VARCHAR(80)  NOT NULL DEFAULT 'Đen',
    `colors`         JSON NULL COMMENT 'Giữ lại để tương thích dữ liệu cũ; màu thật nằm ở product_colors',
    `description`    TEXT NULL,
    `image`          VARCHAR(500) NOT NULL DEFAULT '',
    `price`          BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Giá thấp nhất của các biến thể',
    `original_price` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `stock`          INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Tổng tồn kho của các biến thể',
    `status`         TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = đang bán, 0 = ngừng bán',
    `is_featured`    TINYINT(1) NOT NULL DEFAULT 1,
    `is_new`         TINYINT(1) NOT NULL DEFAULT 0,
    `is_promo`       TINYINT(1) NOT NULL DEFAULT 0,
    `rating`         DECIMAL(2,1) NOT NULL DEFAULT 5.0,
    `reviews`        INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_products_category` (`category`),
    KEY `idx_products_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Bảng màu sắc: 1 sản phẩm có nhiều màu
-- ------------------------------------------------------------
CREATE TABLE `product_colors` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NOT NULL,
    `name`       VARCHAR(80) NOT NULL,
    `hex`        CHAR(7) NOT NULL DEFAULT '#64748b',
    `image`      VARCHAR(500) NOT NULL DEFAULT '',
    `sort_order` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_product_color_name` (`product_id`, `name`),
    KEY `idx_colors_product` (`product_id`),
    CONSTRAINT `fk_product_colors_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Bảng biến thể: màu + dung lượng/cấu hình + SKU + giá + kho
-- ------------------------------------------------------------
CREATE TABLE `product_variants` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id`     INT UNSIGNED NOT NULL,
    `sku`            VARCHAR(100) NOT NULL,
    `color`          VARCHAR(80)  NOT NULL,
    `storage`        VARCHAR(100) NOT NULL DEFAULT 'Tiêu chuẩn',
    `price`          BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `original_price` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `stock`          INT UNSIGNED NOT NULL DEFAULT 0,
    `image`          VARCHAR(500) NOT NULL DEFAULT '',
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_variant_sku` (`sku`),
    UNIQUE KEY `uq_product_variant` (`product_id`, `color`, `storage`),
    KEY `idx_variants_product` (`product_id`),
    CONSTRAINT `fk_product_variants_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================
-- DỮ LIỆU MẪU 9 SẢN PHẨM + MÀU SẮC + BIẾN THỂ
-- Import sau khi đã import database/products.sql
-- Có thể import lại nhiều lần: file sẽ xóa dữ liệu sản phẩm cũ trước khi thêm.
-- ============================================================

SET NAMES utf8mb4;
USE `hhta`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `product_variants`;
TRUNCATE TABLE `product_colors`;
TRUNCATE TABLE `products`;
SET FOREIGN_KEY_CHECKS = 1;

-- Ảnh dùng chung
SET @img_ip15          = 'https://images.unsplash.com/photo-1695048133142-1a20484d2569?w=600&auto=format&fit=crop&q=80';
SET @img_ip15_blue     = 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=600&auto=format&fit=crop&q=80';
SET @img_ip15_pink     = 'https://images.unsplash.com/photo-1510557880182-3d4d3cba35a5?w=600&auto=format&fit=crop&q=80';
SET @img_ip15_yellow   = 'https://images.unsplash.com/photo-1574944985070-8f3ebc6b79d2?w=600&auto=format&fit=crop&q=80';
SET @img_ip16_desert   = 'https://images.unsplash.com/photo-1556656793-08538906a9f8?w=600&auto=format&fit=crop&q=80';
SET @img_ip16_black    = 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?w=600&auto=format&fit=crop&q=80';
SET @img_s24           = 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?w=600&auto=format&fit=crop&q=80';
SET @img_s24_black     = 'https://images.unsplash.com/photo-1580910051074-3eb694886505?w=600&auto=format&fit=crop&q=80';
SET @img_mbp           = 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?w=600&auto=format&fit=crop&q=80';
SET @img_mbp_silver    = 'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?w=600&auto=format&fit=crop&q=80';
SET @img_rog           = 'https://images.unsplash.com/photo-1603302576837-37561b2e2302?w=600&auto=format&fit=crop&q=80';
SET @img_rog_green     = 'https://images.unsplash.com/photo-1541807084-5c52b6b3adef?w=600&auto=format&fit=crop&q=80';
SET @img_dell          = 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=600&auto=format&fit=crop&q=80';
SET @img_ipad          = 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?w=600&auto=format&fit=crop&q=80';
SET @img_ipad_black    = 'https://images.unsplash.com/photo-1561154464-82e9adf32764?w=600&auto=format&fit=crop&q=80';
SET @img_airpods       = 'https://images.unsplash.com/photo-1600294037681-c80b4cb5b434?w=600&auto=format&fit=crop&q=80';
SET @img_mx            = 'https://images.unsplash.com/photo-1615663245857-ac93bb7c39e7?w=600&auto=format&fit=crop&q=80';
SET @img_mx_gray       = 'https://images.unsplash.com/photo-1587829741301-dc798b83add3?w=600&auto=format&fit=crop&q=80';

-- ------------------------------------------------------------
-- 1. SẢN PHẨM
-- ------------------------------------------------------------
INSERT INTO `products`
    (`id`, `name`, `brand`, `category`, `color`, `description`, `image`, `price`, `original_price`, `stock`, `status`, `is_featured`, `is_new`, `is_promo`, `rating`, `reviews`)
VALUES
    (1, 'iPhone 15', 'Apple', 'phone', 'Đen',
     'iPhone 15 đột phá với màn hình Dynamic Island thông minh, camera chính 48MP sắc nét gấp 4 lần, cổng sạc USB-C hiện đại và mặt lưng kính pha màu bền bỉ tuyệt đẹp.',
     @img_ip15, 18000000, 20000000, 90, 1, 1, 1, 1, 4.9, 245),

    (2, 'iPhone 16 Pro Max', 'Apple', 'phone', 'Titan Tự Nhiên',
     'iPhone 16 Pro Max với chip A18 Pro mạnh mẽ, khung viền Titan siêu bền nhẹ, nút Điều khiển Camera tiện lợi và màn hình 6.9 inch lớn nhất từng có.',
     @img_ip15, 34990000, 36990000, 78, 1, 1, 1, 1, 5.0, 312),

    (3, 'Samsung Galaxy S24 Ultra', 'Samsung', 'phone', 'Xám Titan',
     'Điện thoại quyền năng Galaxy AI, khung viền Titan chuẩn quân đội, bút S-Pen đa năng và camera zoom 100x siêu sắc nét.',
     @img_s24, 28990000, 33990000, 66, 1, 1, 1, 1, 4.9, 180),

    (4, 'MacBook Pro 14 M3', 'Apple', 'laptop', 'Xám Không Gian',
     'MacBook Pro 14 inch trang bị vi xử lý Apple M3 Pro, màn hình Liquid Retina XDR 120Hz siêu nét, thời lượng pin lên đến 18 giờ làm việc liên tục.',
     @img_mbp, 46990000, 49990000, 33, 1, 1, 1, 1, 5.0, 96),

    (5, 'Laptop ASUS ROG Strix G16', 'ASUS', 'laptop', 'Eclipse Gray',
     'Chiến hạm gaming với Intel Core i9 thế hệ 14, card đồ họa NVIDIA RTX 4070, màn hình 2.5K 240Hz chuẩn màu 100% DCI-P3 cùng tản nhiệt 3 quạt siêu mát.',
     @img_rog, 39990000, 44990000, 26, 1, 1, 1, 1, 4.9, 82),

    (6, 'Laptop Dell XPS 15 9530', 'Dell', 'laptop', 'Bạc Bạch Kim',
     'Kiệt tác thiết kế từ nhôm nguyên khối và sợi carbon cao cấp, màn hình OLED viền InfinityEdge siêu mỏng, hiệu năng đồ họa mạnh mẽ cho creator chuyên nghiệp.',
     @img_dell, 48990000, 53990000, 18, 1, 1, 0, 1, 4.8, 64),

    (7, 'iPad Pro 11 inch M4', 'Apple', 'tablet', 'Bạc Silver',
     'iPad mỏng nhất từng được Apple chế tạo, trang bị chip Apple M4 siêu tốc độ và màn hình Ultra Retina XDR Tandem OLED đỉnh cao.',
     @img_ipad, 27490000, 28990000, 57, 1, 1, 1, 1, 5.0, 110),

    (8, 'Tai nghe Apple AirPods Pro 2 USB-C', 'Apple', 'accessory', 'Trắng',
     'Khả năng chống ồn chủ động gấp 2 lần, chế độ Xuyên âm thông minh, âm thanh không gian cá nhân hóa và cổng sạc USB-C hiện đại.',
     @img_airpods, 5490000, 6190000, 50, 1, 1, 1, 1, 4.9, 215),

    (9, 'Chuột Không Dây Logitech MX Master 3S', 'Logitech', 'accessory', 'Đen Graphite',
     'Chuột không dây cao cấp công thái học với con lăn từ tính MagSpeed siêu êm, cảm biến 8000 DPI lướt mượt trên mọi bề mặt kể cả kính.',
     @img_mx, 2090000, 2490000, 70, 1, 1, 0, 1, 4.9, 310);

-- ------------------------------------------------------------
-- 2. MÀU SẮC (dùng để hiển thị nút chọn màu)
-- ------------------------------------------------------------
INSERT INTO `product_colors` (`product_id`, `name`, `hex`, `image`, `sort_order`) VALUES
    (1, 'Đen',          '#1f2937', @img_ip15,         0),
    (1, 'Xanh dương',   '#38bdf8', @img_ip15_blue,    1),
    (1, 'Hồng',         '#f472b6', @img_ip15_pink,    2),
    (1, 'Vàng',         '#facc15', @img_ip15_yellow,  3),

    (2, 'Titan Tự Nhiên', '#9ca3af', @img_ip15,        0),
    (2, 'Titan Sa Mạc',   '#d97706', @img_ip16_desert, 1),
    (2, 'Titan Đen',      '#111827', @img_ip16_black,  2),

    (3, 'Xám Titan',   '#6b7280', @img_s24,        0),
    (3, 'Đen Titan',   '#1f2937', @img_s24_black,  1),
    (3, 'Vàng Titan',  '#eab308', @img_s24,        2),

    (4, 'Xám Không Gian', '#4b5563', @img_mbp,        0),
    (4, 'Bạc Silver',     '#e2e8f0', @img_mbp_silver, 1),

    (5, 'Eclipse Gray', '#374151', @img_rog,       0),
    (5, 'Volt Green',   '#15803d', @img_rog_green, 1),

    (6, 'Bạc Bạch Kim', '#cbd5e1', @img_dell, 0),

    (7, 'Bạc Silver',    '#e2e8f0', @img_ipad,       0),
    (7, 'Đen Không Gian', '#1f2937', @img_ipad_black, 1),

    (8, 'Trắng', '#ffffff', @img_airpods, 0),

    (9, 'Đen Graphite',  '#1f2937', @img_mx,      0),
    (9, 'Xám Pale Gray', '#e2e8f0', @img_mx_gray, 1);

-- ------------------------------------------------------------
-- 3. BIẾN THỂ (màu + dung lượng + SKU + giá + tồn kho)
-- ------------------------------------------------------------
INSERT INTO `product_variants`
    (`product_id`, `sku`, `color`, `storage`, `price`, `original_price`, `stock`, `image`)
VALUES
    -- iPhone 15
    (1, 'IP15-BLK-128', 'Đen', '128GB', 18000000, 20000000, 20, @img_ip15),
    (1, 'IP15-BLK-256', 'Đen', '256GB', 20000000, 22500000, 15, @img_ip15),
    (1, 'IP15-BLK-512', 'Đen', '512GB', 24000000, 26500000,  8, @img_ip15),
    (1, 'IP15-BLU-128', 'Xanh dương', '128GB', 18000000, 20000000, 18, @img_ip15_blue),
    (1, 'IP15-BLU-256', 'Xanh dương', '256GB', 20500000, 23000000, 12, @img_ip15_blue),
    (1, 'IP15-PNK-128', 'Hồng', '128GB', 18500000, 20500000, 10, @img_ip15_pink),
    (1, 'IP15-PNK-256', 'Hồng', '256GB', 21000000, 23500000,  7, @img_ip15_pink),
    (1, 'IP15-YEL-128', 'Vàng', '128GB', 18000000, 20000000,  0, @img_ip15_yellow),

    -- iPhone 16 Pro Max
    (2, 'IP16PM-NAT-256', 'Titan Tự Nhiên', '256GB', 34990000, 36990000, 25, @img_ip15),
    (2, 'IP16PM-NAT-512', 'Titan Tự Nhiên', '512GB', 40990000, 42990000, 15, @img_ip15),
    (2, 'IP16PM-DES-256', 'Titan Sa Mạc',   '256GB', 35490000, 37490000, 20, @img_ip16_desert),
    (2, 'IP16PM-BLK-256', 'Titan Đen',      '256GB', 34990000, 36990000, 18, @img_ip16_black),

    -- Samsung Galaxy S24 Ultra
    (3, 'S24U-GRY-256', 'Xám Titan', '256GB', 28990000, 33990000, 30, @img_s24),
    (3, 'S24U-GRY-512', 'Xám Titan', '512GB', 33490000, 37990000, 14, @img_s24),
    (3, 'S24U-BLK-256', 'Đen Titan', '256GB', 28990000, 33990000, 22, @img_s24_black),

    -- MacBook Pro 14 M3
    (4, 'MBP14-GRY-512', 'Xám Không Gian', '18GB / 512GB', 46990000, 49990000, 15, @img_mbp),
    (4, 'MBP14-GRY-1TB', 'Xám Không Gian', '36GB / 1TB',   58990000, 62990000,  8, @img_mbp),
    (4, 'MBP14-SLV-512', 'Bạc Silver',     '18GB / 512GB', 46990000, 49990000, 10, @img_mbp_silver),

    -- Laptop ASUS ROG Strix G16
    (5, 'ROG-G16-16G', 'Eclipse Gray', '16GB / 512GB SSD', 39990000, 44990000, 16, @img_rog),
    (5, 'ROG-G16-32G', 'Eclipse Gray', '32GB / 1TB SSD',   47990000, 52990000, 10, @img_rog),

    -- Laptop Dell XPS 15 9530
    (6, 'XPS15-I7-512', 'Bạc Bạch Kim', 'i7 / 16GB / 512GB', 48990000, 53990000, 12, @img_dell),
    (6, 'XPS15-I9-1TB', 'Bạc Bạch Kim', 'i9 / 32GB / 1TB',   62990000, 67990000,  6, @img_dell),

    -- iPad Pro 11 inch M4
    (7, 'IPAD-M4-SLV-256', 'Bạc Silver',    '256GB', 27490000, 28990000, 24, @img_ipad),
    (7, 'IPAD-M4-SLV-512', 'Bạc Silver',    '512GB', 32490000, 34990000, 15, @img_ipad),
    (7, 'IPAD-M4-BLK-256', 'Đen Không Gian', '256GB', 27490000, 28990000, 18, @img_ipad_black),

    -- Tai nghe Apple AirPods Pro 2 USB-C
    (8, 'APP2-USBC', 'Trắng', 'Tiêu chuẩn', 5490000, 6190000, 50, @img_airpods),

    -- Chuột Logitech MX Master 3S
    (9, 'MXM3S-BLK', 'Đen Graphite',  'Không dây Bluetooth / Bolt', 2090000, 2490000, 45, @img_mx),
    (9, 'MXM3S-GRY', 'Xám Pale Gray', 'Không dây Bluetooth / Bolt', 2190000, 2590000, 25, @img_mx_gray);

-- ------------------------------------------------------------
-- 4. Đồng bộ lại giá thấp nhất, tổng kho và cột colors (JSON)
-- ------------------------------------------------------------
UPDATE `products` p
JOIN (
    SELECT `product_id`,
           MIN(`price`) AS `min_price`,
           SUM(`stock`) AS `total_stock`
    FROM `product_variants`
    GROUP BY `product_id`
) t ON t.`product_id` = p.`id`
SET p.`price` = t.`min_price`,
    p.`stock` = t.`total_stock`;

UPDATE `products` p
JOIN (
    SELECT `product_id`,
           JSON_ARRAYAGG(JSON_OBJECT('name', `name`, 'hex', `hex`, 'image', `image`)) AS `colors_json`
    FROM `product_colors`
    GROUP BY `product_id`
) t ON t.`product_id` = p.`id`
SET p.`colors` = t.`colors_json`;
