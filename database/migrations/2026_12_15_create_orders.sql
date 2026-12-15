-- Bảng orders (thông tin chung không phụ thuộc ngôn ngữ)
-- và order_items (lưu snapshot chi tiết theo từng language_code để hỗ trợ đổi ngôn ngữ & tìm kiếm theo ngôn ngữ)

CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_code` VARCHAR(32) NOT NULL,
    `customer_name` VARCHAR(150) NOT NULL,
    `customer_phone_country` VARCHAR(10) NOT NULL DEFAULT '+84',
    `customer_phone` VARCHAR(30) NOT NULL,
    `customer_email` VARCHAR(150) NOT NULL DEFAULT '',
    `shipping_address` TEXT NOT NULL,
    `note` TEXT NULL,
    `status` ENUM('pending', 'confirmed', 'shipping', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_code` (`order_code`),
    KEY `idx_orders_status` (`status`),
    KEY `idx_orders_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED NOT NULL,
    `line_number` INT UNSIGNED NOT NULL,
    `product_group_id` INT UNSIGNED NOT NULL,
    `variant_group_id` INT UNSIGNED NULL,
    `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `product_name` VARCHAR(255) NOT NULL,
    `product_sku` VARCHAR(100) NOT NULL DEFAULT '',
    `product_image` VARCHAR(255) NOT NULL DEFAULT '',
    `variant_attributes` JSON NULL,
    `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `discount_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `final_unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `currency_code` VARCHAR(10) NOT NULL DEFAULT 'VND',
    `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
    `line_total` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_order_items_order_line_lang` (`order_id`, `line_number`, `language_code`),
    KEY `idx_order_items_order_lang` (`order_id`, `language_code`),
    KEY `idx_order_items_lang_name` (`language_code`, `product_name`),
    CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_order_items_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
