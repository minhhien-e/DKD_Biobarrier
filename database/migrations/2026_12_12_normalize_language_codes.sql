CREATE TABLE IF NOT EXISTS `languages` (
    `code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `locale` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (`code`),
    CONSTRAINT `chk_languages_code` CHECK (REGEXP_LIKE(`code`, '^[a-z]{2,3}(-[a-z0-9]{2,8})*$', 'c')),
    CONSTRAINT `chk_languages_locale` CHECK (REGEXP_LIKE(`locale`, '^[a-z]{2,3}([-_][a-zA-Z0-9]{2,8})*$', 'c')),
    CONSTRAINT `chk_languages_name` CHECK (CHAR_LENGTH(TRIM(`name`)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `languages` (`code`, `name`, `locale`) VALUES
    ('vi', 'Tiếng Việt', 'vi_VN'),
    ('en', 'English', 'en_US'),
    ('ja', '日本語', 'ja_JP')
ON DUPLICATE KEY UPDATE `code` = `languages`.`code`;

-- Reject unregistered legacy codes or slug collisions before altering the content tables.
CREATE TEMPORARY TABLE `language_migration_check` (
    `valid` TINYINT NOT NULL CHECK (`valid` = 1)
);

INSERT INTO `language_migration_check` (`valid`)
SELECT NOT EXISTS (
    SELECT 1 FROM (
    SELECT CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END AS code FROM `categories`
    UNION ALL
    SELECT CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END AS code FROM `products`
    UNION ALL
    SELECT CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END AS code FROM `news_categories`
    UNION ALL
    SELECT CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END AS code FROM `news`
    ) AS legacy
    LEFT JOIN `languages` ON `languages`.`code` = legacy.code
    WHERE `languages`.`code` IS NULL
) AND NOT EXISTS (
    SELECT 1 FROM `categories` GROUP BY CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END, `slug` HAVING COUNT(*) > 1
    UNION ALL
    SELECT 1 FROM `products` GROUP BY CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END, `slug` HAVING COUNT(*) > 1
    UNION ALL
    SELECT 1 FROM `news_categories` GROUP BY CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END, `slug` HAVING COUNT(*) > 1
    UNION ALL
    SELECT 1 FROM `news` GROUP BY CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END, `slug` HAVING COUNT(*) > 1
);

DROP TEMPORARY TABLE `language_migration_check`;

ALTER TABLE `categories`
    ADD COLUMN `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi' AFTER `slug`;

UPDATE `categories` SET `language_code` = CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END;

ALTER TABLE `categories`
    DROP INDEX `uq_categories_language_slug`,
    DROP COLUMN `language`,
    ADD UNIQUE KEY `uq_categories_language_slug` (`language_code`, `slug`),
    ADD CONSTRAINT `fk_categories_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE RESTRICT ON DELETE RESTRICT;

ALTER TABLE `products`
    ADD COLUMN `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi' AFTER `slug`;

UPDATE `products` SET `language_code` = CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END;

ALTER TABLE `products`
    DROP INDEX `uq_products_language_slug`,
    DROP COLUMN `language`,
    ADD UNIQUE KEY `uq_products_language_slug` (`language_code`, `slug`),
    ADD CONSTRAINT `fk_products_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE RESTRICT ON DELETE RESTRICT;

ALTER TABLE `news_categories`
    ADD COLUMN `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi' AFTER `slug`;

UPDATE `news_categories` SET `language_code` = CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END;

ALTER TABLE `news_categories`
    DROP INDEX `uq_news_categories_language_slug`,
    DROP COLUMN `language`,
    ADD UNIQUE KEY `uq_news_categories_language_slug` (`language_code`, `slug`),
    ADD CONSTRAINT `fk_news_categories_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE RESTRICT ON DELETE RESTRICT;

ALTER TABLE `news`
    ADD COLUMN `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi' AFTER `slug`;

UPDATE `news` SET `language_code` = CASE WHEN LOWER(TRIM(`language`)) = 'vn' THEN 'vi' ELSE LOWER(TRIM(`language`)) END;

ALTER TABLE `news`
    DROP INDEX `uq_news_language_slug`,
    DROP COLUMN `language`,
    ADD UNIQUE KEY `uq_news_language_slug` (`language_code`, `slug`),
    ADD CONSTRAINT `fk_news_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE RESTRICT ON DELETE RESTRICT;

ALTER TABLE `site_contents`
    ADD COLUMN `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi' AFTER `section_key`,
    DROP INDEX `uq_site_contents_key`,
    ADD UNIQUE KEY `uq_site_contents_language_key` (`language_code`, `section_key`),
    ADD CONSTRAINT `fk_site_contents_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE RESTRICT ON DELETE RESTRICT;

-- Preserve a localized title when a canonical section exists with an empty title.
UPDATE `site_contents` AS target
JOIN `site_contents` AS source
    ON source.section_key = CONCAT(target.section_key, '_', target.language_code)
SET target.title = source.title
WHERE target.section_key IN ('home_schema', 'about_schema', 'products_schema')
    AND TRIM(target.title) = '' AND source.is_visible = 1 AND TRIM(source.title) <> '';

-- Move the localized page settings stored with a locale suffix to the canonical section key.
UPDATE `site_contents` AS source
JOIN `languages` AS lang
    ON source.section_key IN (
        CONCAT('home_schema_', lang.code),
        CONCAT('about_schema_', lang.code),
        CONCAT('products_schema_', lang.code)
    )
LEFT JOIN `site_contents` AS target
    ON target.section_key = LEFT(source.section_key, CHAR_LENGTH(source.section_key) - CHAR_LENGTH(lang.code) - 1)
    AND target.language_code = lang.code
SET source.section_key = LEFT(source.section_key, CHAR_LENGTH(source.section_key) - CHAR_LENGTH(lang.code) - 1),
    source.language_code = lang.code
WHERE target.id IS NULL;
