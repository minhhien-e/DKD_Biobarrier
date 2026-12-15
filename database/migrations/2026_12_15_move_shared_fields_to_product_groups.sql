-- Chuyển các thuộc tính dùng chung (image, gallery, tags, danh mục) lên product_groups
-- để chỉnh 1 lần áp dụng chung cho mọi bản dịch (VI / EN / JA) trong cùng nhóm sản phẩm.

ALTER TABLE `product_groups`
    ADD COLUMN `image` VARCHAR(255) NOT NULL DEFAULT '' AFTER `sort_order`,
    ADD COLUMN `gallery` JSON NULL AFTER `image`,
    ADD COLUMN `tags` JSON NULL AFTER `gallery`;

-- Copy dữ liệu từ bản dịch ưu tiên (VI hoặc bản ghi đầu tiên của mỗi group) lên product_groups
UPDATE `product_groups` g
JOIN (
    SELECT p.group_id, p.image, p.gallery, p.tags
    FROM `products` p
    INNER JOIN (
        SELECT group_id,
               COALESCE(
                   MIN(CASE WHEN language_code = 'vi' THEN id END),
                   MIN(id)
               ) AS rep_id
        FROM `products`
        GROUP BY group_id
    ) r ON r.rep_id = p.id
) src ON src.group_id = g.id
SET g.`image` = src.`image`,
    g.`gallery` = src.`gallery`,
    g.`tags` = src.`tags`;

-- Bảng trung gian gắn nhóm sản phẩm <-> nhóm danh mục (dùng chung cho mọi ngôn ngữ)
CREATE TABLE IF NOT EXISTS `product_group_categories` (
    `product_group_id` INT UNSIGNED NOT NULL,
    `category_group_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`product_group_id`, `category_group_id`),
    KEY `idx_pgc_category_group` (`category_group_id`),
    CONSTRAINT `fk_pgc_product_group` FOREIGN KEY (`product_group_id`) REFERENCES `product_groups` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_pgc_category_group` FOREIGN KEY (`category_group_id`) REFERENCES `category_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chuyển dữ liệu từ product_categories sang product_group_categories
INSERT IGNORE INTO `product_group_categories` (`product_group_id`, `category_group_id`)
SELECT p.`group_id`, c.`group_id`
FROM `product_categories` pc
JOIN `products` p ON p.`id` = pc.`product_id`
JOIN `categories` c ON c.`id` = pc.`category_id`;

-- Bổ sung từ products.category_id nếu có bản ghi chưa nằm trong product_categories
INSERT IGNORE INTO `product_group_categories` (`product_group_id`, `category_group_id`)
SELECT p.`group_id`, c.`group_id`
FROM `products` p
JOIN `categories` c ON c.`id` = p.`category_id`
WHERE p.`category_id` IS NOT NULL;
