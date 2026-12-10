CREATE TABLE IF NOT EXISTS `news_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `parent_id` INT UNSIGNED NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `image` VARCHAR(500) NOT NULL DEFAULT '',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_news_categories_slug` (`slug`),
    KEY `idx_news_categories_parent_id` (`parent_id`),
    CONSTRAINT `fk_news_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `news_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

-- Preserve IDs for existing article assignments and copy the ancestors they need.
INSERT INTO `news_categories` (`id`, `name`, `slug`, `description`, `image`, `created_at`)
WITH RECURSIVE `assigned_categories` AS (
    SELECT DISTINCT `category_id` AS `id`
    FROM `news`
    WHERE `category_id` IS NOT NULL
    UNION DISTINCT
    SELECT `category`.`parent_id`
    FROM `categories` AS `category`
    INNER JOIN `assigned_categories` AS `assigned` ON `assigned`.`id` = `category`.`id`
    WHERE `category`.`parent_id` IS NOT NULL
)
SELECT `category`.`id`, `category`.`name`, `category`.`slug`,
       `category`.`description`, `category`.`image`, `category`.`created_at`
FROM `assigned_categories` AS `assigned`
INNER JOIN `categories` AS `category` ON `category`.`id` = `assigned`.`id`
LEFT JOIN `news_categories` AS `copied` ON `copied`.`id` = `category`.`id`
WHERE `copied`.`id` IS NULL;

UPDATE `news_categories` AS `copied`
INNER JOIN `categories` AS `category` ON `category`.`id` = `copied`.`id`
INNER JOIN `news_categories` AS `parent` ON `parent`.`id` = `category`.`parent_id`
SET `copied`.`parent_id` = `parent`.`id`
WHERE `copied`.`parent_id` IS NULL;

COMMIT;

ALTER TABLE `news`
    ADD CONSTRAINT `fk_news_article_category` FOREIGN KEY (`category_id`) REFERENCES `news_categories` (`id`) ON DELETE SET NULL;

ALTER TABLE `news` DROP FOREIGN KEY `fk_news_category`;
