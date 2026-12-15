-- Migration tương thích nâng cấp:
-- 1. Giá gốc VND dùng chung trên product_variant_groups.price
-- 2. Đơn hàng: language_code, total_amount (VND), idempotency_key, stock_restored trên orders
-- 3. Order items: 1 dòng duy nhất cho mỗi line_number, lưu bản dịch snapshot vào translations JSON
-- 4. Bảng order_status_histories ghi lịch sử chuyển trạng thái

-- ============================================================
-- 1. Chuyển giá gốc VND lên product_variant_groups
-- ============================================================
ALTER TABLE `product_variant_groups`
    ADD COLUMN `price` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `sku`;

-- Copy giá VND (ưu tiên bản VI, fallback bản ghi đầu tiên) lên product_variant_groups.price
UPDATE `product_variant_groups` pvg
JOIN (
    SELECT pv.`variant_group_id`,
           COALESCE(
               MAX(CASE WHEN pv.`language_code` = 'vi' AND pv.`price` > 0 THEN pv.`price` END),
               MAX(pv.`price`)
           ) AS base_price
    FROM `product_variants` pv
    GROUP BY pv.`variant_group_id`
) src ON src.`variant_group_id` = pvg.`id`
SET pvg.`price` = src.`base_price`
WHERE pvg.`price` = 0;

-- ============================================================
-- 2. Bổ sung trường quản trị & chống trùng đơn trên orders
-- ============================================================
ALTER TABLE `orders`
    ADD COLUMN `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi' AFTER `note`,
    ADD COLUMN `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `language_code`,
    ADD COLUMN `idempotency_key` VARCHAR(64) NULL AFTER `order_code`,
    ADD COLUMN `stock_restored` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`,
    ADD UNIQUE KEY `uq_orders_idempotency_key` (`idempotency_key`),
    ADD CONSTRAINT `fk_orders_language_code` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE CASCADE ON DELETE RESTRICT;

-- ============================================================
-- 3. Bổ sung cột translations JSON trên order_items (bảo toàn snapshot cũ)
-- ============================================================
ALTER TABLE `order_items`
    ADD COLUMN `translations` JSON NULL AFTER `variant_attributes`;

-- Bảo toàn snapshot đa ngôn ngữ của các đơn cũ vào dòng VI (nếu có nhiều dòng cùng order_id + line_number)
UPDATE `order_items` oi
JOIN (
    SELECT `order_id`, `line_number`,
           JSON_OBJECTAGG(
               `language_code`,
               JSON_OBJECT('name', `product_name`, 'variant_attributes', COALESCE(`variant_attributes`, JSON_OBJECT()))
           ) AS merged_translations
    FROM `order_items`
    GROUP BY `order_id`, `line_number`
) m ON m.`order_id` = oi.`order_id` AND m.`line_number` = oi.`line_number`
SET oi.`translations` = m.`merged_translations`
WHERE oi.`translations` IS NULL;

-- Xóa các dòng nhân bản không phải dòng đại diện (giữ ưu tiên VI, hoặc dòng id nhỏ nhất) để mỗi line_number chỉ còn 1 order_item duy nhất
DELETE oi FROM `order_items` oi
LEFT JOIN (
    SELECT `order_id`, `line_number`,
           COALESCE(
               MIN(CASE WHEN `language_code` = 'vi' THEN `id` END),
               MIN(`id`)
           ) AS keep_id
    FROM `order_items`
    GROUP BY `order_id`, `line_number`
) k ON k.`order_id` = oi.`order_id` AND k.`line_number` = oi.`line_number` AND k.`keep_id` = oi.`id`
WHERE k.`keep_id` IS NULL;

-- Cập nhật total_amount (VND) cho các đơn cũ từ order_items
UPDATE `orders` o
JOIN (
    SELECT `order_id`, COALESCE(SUM(`line_total`), 0) AS sum_total
    FROM `order_items`
    GROUP BY `order_id`
) s ON s.`order_id` = o.`id`
SET o.`total_amount` = s.`sum_total`
WHERE o.`total_amount` = 0;

-- ============================================================
-- 4. Bảng lịch sử thay đổi trạng thái đơn hàng
-- ============================================================
CREATE TABLE IF NOT EXISTS `order_status_histories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL,
    `from_status` VARCHAR(30) NULL,
    `to_status` VARCHAR(30) NOT NULL,
    `note` VARCHAR(255) NOT NULL DEFAULT '',
    `changed_by` VARCHAR(100) NOT NULL DEFAULT 'system',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_osh_order_id` (`order_id`),
    CONSTRAINT `fk_osh_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
