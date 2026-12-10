ALTER TABLE `products`
    ADD COLUMN `sku` VARCHAR(100) NOT NULL DEFAULT '' AFTER `slug`;

ALTER TABLE `reviews`
    ADD COLUMN `product_id` INT UNSIGNED NULL AFTER `id`,
    ADD KEY `idx_reviews_product_id` (`product_id`),
    ADD CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`)
        REFERENCES `products` (`id`) ON DELETE SET NULL;
