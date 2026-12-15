-- Chuyển hoàn toàn SKU và Giá vào Variant (product_variant_groups.sku và product_variants.price)
-- Xóa cột price trên products & product_groups và sku trên product_groups

-- 1. Bảo toàn SKU cũ từ product_groups sang product_variant_groups nếu chưa có
UPDATE `product_variant_groups` pvg
JOIN `product_groups` g ON g.`id` = pvg.`product_group_id`
SET pvg.`sku` = g.`sku`
WHERE pvg.`sku` = '' AND g.`sku` <> '';

-- 2. Bảo toàn giá cũ từ products sang product_variants nếu chưa có bản ghi variant cho ngôn ngữ đó
INSERT IGNORE INTO `product_variants` (`variant_group_id`, `language_code`, `volume`, `price`)
SELECT vg.`default_variant_group_id`, p.`language_code`, '', p.`price`
FROM `products` p
JOIN (
    SELECT `product_group_id`, MIN(`id`) AS default_variant_group_id
    FROM `product_variant_groups`
    GROUP BY `product_group_id`
) vg ON vg.`product_group_id` = p.`group_id`
WHERE p.`price` > 0;

UPDATE `product_variants` pv
JOIN `product_variant_groups` pvg ON pvg.`id` = pv.`variant_group_id`
JOIN `products` p ON p.`group_id` = pvg.`product_group_id` AND p.`language_code` = pv.`language_code`
SET pv.`price` = p.`price`
WHERE pv.`price` = 0 AND p.`price` > 0;

-- 3. Xóa cột price và sku khỏi products & product_groups
ALTER TABLE `products`
    DROP COLUMN `price`;

ALTER TABLE `product_groups`
    DROP COLUMN `sku`,
    DROP COLUMN `price`;
