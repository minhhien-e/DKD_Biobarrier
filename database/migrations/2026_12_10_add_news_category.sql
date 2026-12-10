ALTER TABLE `news`
    ADD COLUMN `category_id` INT UNSIGNED NULL AFTER `id`,
    ADD KEY `idx_news_category_id` (`category_id`),
    ADD CONSTRAINT `fk_news_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;
