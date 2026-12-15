-- Mô hình Product Variant Group & Product Variant đa ngôn ngữ
-- Chuyển stock_quantity từ product_groups sang product_variant_groups

CREATE TABLE IF NOT EXISTS `product_variant_groups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_group_id` INT UNSIGNED NOT NULL,
    `sku` VARCHAR(100) NOT NULL DEFAULT '',
    `stock_quantity` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pvg_product_group` (`product_group_id`),
    CONSTRAINT `fk_pvg_product_group` FOREIGN KEY (`product_group_id`) REFERENCES `product_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_variants` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `variant_group_id` INT UNSIGNED NOT NULL,
    `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `volume` VARCHAR(100) NOT NULL,
    `price` DECIMAL(15,2) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_product_variants_group_lang` (`variant_group_id`, `language_code`),
    KEY `idx_pv_language_code` (`language_code`),
    CONSTRAINT `fk_pv_variant_group` FOREIGN KEY (`variant_group_id`) REFERENCES `product_variant_groups` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pv_language_code` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chuyển tồn kho hiện có từ product_groups sang 1 variant group mặc định cho mỗi product_group
INSERT INTO `product_variant_groups` (`product_group_id`, `sku`, `stock_quantity`, `is_active`, `sort_order`)
SELECT g.`id`, g.`sku`, g.`stock_quantity`, g.`is_active`, 0
FROM `product_groups` g
WHERE NOT EXISTS (
    SELECT 1 FROM `product_variant_groups` vg WHERE vg.`product_group_id` = g.`id`
);

-- Bỏ cột stock_quantity khỏi product_groups (tồn kho giờ quản lý trên product_variant_groups)
ALTER TABLE `product_groups`
    DROP COLUMN `stock_quantity`;
