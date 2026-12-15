-- Hỗ trợ 1 sản phẩm thuộc nhiều danh mục (quan hệ nhiều-nhiều)

CREATE TABLE IF NOT EXISTS `product_categories` (
    `product_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`product_id`, `category_id`),
    KEY `idx_product_categories_category` (`category_id`),
    CONSTRAINT `fk_product_categories_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_product_categories_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chuyển dữ liệu category_id hiện có sang bảng trung gian
INSERT IGNORE INTO `product_categories` (`product_id`, `category_id`)
SELECT `id`, `category_id`
FROM `products`
WHERE `category_id` IS NOT NULL;
