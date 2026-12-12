ALTER TABLE `categories`
    ADD COLUMN `language` VARCHAR(10) NOT NULL DEFAULT 'vn' AFTER `slug`,
    DROP INDEX `uq_categories_slug`,
    ADD UNIQUE KEY `uq_categories_language_slug` (`language`, `slug`);
