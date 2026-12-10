CREATE TABLE IF NOT EXISTS `seo_schema` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` ENUM('product', 'category', 'news', 'page') NOT NULL,
    `target_key` VARCHAR(190) COLLATE utf8mb4_bin NOT NULL COMMENT 'Page key for pages, entity ID for other types',
    `json_ld` LONGTEXT NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_seo_schema_target` (`type`, `target_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
