-- Hỗ trợ lưu variant_group_id trong giỏ hàng cart_items

ALTER TABLE `cart_items`
    ADD COLUMN `variant_group_id` INT UNSIGNED NULL AFTER `product_group_id`,
    ADD KEY `idx_cart_items_variant_group` (`variant_group_id`),
    ADD CONSTRAINT `fk_cart_items_variant_group` FOREIGN KEY (`variant_group_id`) REFERENCES `product_variant_groups` (`id`) ON DELETE CASCADE;

-- Gắn variant_group_id mặc định cho các dòng cart_items hiện có
UPDATE `cart_items` ci
JOIN (
    SELECT `product_group_id`, MIN(`id`) AS default_variant_group_id
    FROM `product_variant_groups`
    GROUP BY `product_group_id`
) vg ON vg.`product_group_id` = ci.`product_group_id`
SET ci.`variant_group_id` = vg.`default_variant_group_id`
WHERE ci.`variant_group_id` IS NULL;

-- Đổi unique key để 1 giỏ hàng có thể chứa nhiều dung tích (variant) khác nhau của cùng 1 sản phẩm
ALTER TABLE `cart_items`
    DROP INDEX `uq_cart_items_token_group`,
    ADD UNIQUE KEY `uq_cart_items_token_product_variant` (`cart_token`, `product_group_id`, `variant_group_id`);
