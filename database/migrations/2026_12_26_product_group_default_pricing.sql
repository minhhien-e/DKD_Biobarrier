-- Giá và % giảm mặc định ở cấp product_groups; biến thể để NULL sẽ tự kế thừa, nhập giá trị sẽ ghi đè
ALTER TABLE `product_groups`
    ADD COLUMN `default_price` DECIMAL(15,0) NOT NULL DEFAULT 0 AFTER `sort_order`,
    ADD COLUMN `default_discount_percent` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `default_price`;

ALTER TABLE `product_variant_groups`
    MODIFY COLUMN `price` DECIMAL(15,0) NULL DEFAULT NULL,
    MODIFY COLUMN `discount_percent` TINYINT UNSIGNED NULL DEFAULT NULL;
