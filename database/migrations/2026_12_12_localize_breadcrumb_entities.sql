ALTER TABLE `products`
    ADD COLUMN `language` VARCHAR(10) NOT NULL DEFAULT 'vn' AFTER `slug`,
    DROP INDEX `uq_products_slug`,
    ADD UNIQUE KEY `uq_products_language_slug` (`language`, `slug`);

ALTER TABLE `news_categories`
    ADD COLUMN `language` VARCHAR(10) NOT NULL DEFAULT 'vn' AFTER `slug`,
    DROP INDEX `uq_news_categories_slug`,
    ADD UNIQUE KEY `uq_news_categories_language_slug` (`language`, `slug`);

ALTER TABLE `news`
    ADD COLUMN `language` VARCHAR(10) NOT NULL DEFAULT 'vn' AFTER `slug`,
    DROP INDEX `uq_news_slug`,
    ADD UNIQUE KEY `uq_news_language_slug` (`language`, `slug`);
