ALTER TABLE `product_groups`
    ADD COLUMN `stock_quantity` INT UNSIGNED NOT NULL DEFAULT 100 AFTER `price`;
