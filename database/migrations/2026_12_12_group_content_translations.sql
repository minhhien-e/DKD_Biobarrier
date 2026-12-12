-- Run after 2026_12_12_normalize_language_codes.sql with application writers stopped.
-- Each existing record keeps its ID and starts an independent group.

-- Stage the schema before backfilling. MySQL DDL commits implicitly.
CREATE TABLE `category_groups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `categories` ADD COLUMN `group_id` INT UNSIGNED NULL AFTER `id`;

CREATE TABLE `product_groups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sku` VARCHAR(100) NOT NULL DEFAULT '',
    `price` DECIMAL(12, 0) NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `products` ADD COLUMN `group_id` INT UNSIGNED NULL AFTER `id`;

CREATE TABLE `news_category_groups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `news_categories` ADD COLUMN `group_id` INT UNSIGNED NULL AFTER `id`;

CREATE TABLE `news_groups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE `news` ADD COLUMN `group_id` INT UNSIGNED NULL AFTER `id`;

START TRANSACTION;
INSERT INTO `category_groups` (`id`) SELECT `id` FROM `categories`;
UPDATE `categories` SET `group_id` = `id`;

INSERT INTO `product_groups` (`id`, `sku`, `price`) SELECT `id`, `sku`, `price` FROM `products`;
UPDATE `products` SET `group_id` = `id`;

INSERT INTO `news_category_groups` (`id`) SELECT `id` FROM `news_categories`;
UPDATE `news_categories` SET `group_id` = `id`;

INSERT INTO `news_groups` (`id`) SELECT `id` FROM `news`;
UPDATE `news` SET `group_id` = `id`;
COMMIT;

ALTER TABLE `categories`
    MODIFY COLUMN `group_id` INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY `uq_categories_group_language` (`group_id`, `language_code`),
    ADD CONSTRAINT `fk_categories_group` FOREIGN KEY (`group_id`) REFERENCES `category_groups` (`id`) ON DELETE RESTRICT;

ALTER TABLE `products`
    MODIFY COLUMN `group_id` INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY `uq_products_group_language` (`group_id`, `language_code`),
    ADD CONSTRAINT `fk_products_group` FOREIGN KEY (`group_id`) REFERENCES `product_groups` (`id`) ON DELETE RESTRICT;

ALTER TABLE `news_categories`
    MODIFY COLUMN `group_id` INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY `uq_news_categories_group_language` (`group_id`, `language_code`),
    ADD CONSTRAINT `fk_news_categories_group` FOREIGN KEY (`group_id`) REFERENCES `news_category_groups` (`id`) ON DELETE RESTRICT;

ALTER TABLE `news`
    MODIFY COLUMN `group_id` INT UNSIGNED NOT NULL,
    ADD UNIQUE KEY `uq_news_group_language` (`group_id`, `language_code`),
    ADD CONSTRAINT `fk_news_group` FOREIGN KEY (`group_id`) REFERENCES `news_groups` (`id`) ON DELETE RESTRICT;

-- Shared columns can be removed after all references are enforced.
ALTER TABLE `products` DROP COLUMN `sku`, DROP COLUMN `price`;
