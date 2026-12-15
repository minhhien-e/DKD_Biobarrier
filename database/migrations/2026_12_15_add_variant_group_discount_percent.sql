-- Thêm phần trăm giảm giá (0..100) làm thuộc tính chung trên product_variant_groups

ALTER TABLE `product_variant_groups`
    ADD COLUMN `discount_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `stock_quantity`;
