ALTER TABLE `categories`
    ADD COLUMN `parent_id` INT UNSIGNED NULL AFTER `id`,
    ADD KEY `idx_categories_parent_id` (`parent_id`),
    ADD CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;
