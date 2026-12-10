CREATE TABLE IF NOT EXISTS `seo_metas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `page_key` VARCHAR(150) NOT NULL,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `description` VARCHAR(320) NOT NULL DEFAULT '',
    `keywords` VARCHAR(500) NOT NULL DEFAULT '',
    `canonical_url` VARCHAR(500) NOT NULL DEFAULT '',
    `robots` VARCHAR(100) NOT NULL DEFAULT 'index,follow',
    `og_title` VARCHAR(255) NOT NULL DEFAULT '',
    `og_description` VARCHAR(320) NOT NULL DEFAULT '',
    `og_image` VARCHAR(500) NOT NULL DEFAULT '',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_seo_metas_page_key` (`page_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO seo_metas (page_key, title, description, robots)
VALUES
('home', 'DKD Bio Barrier - Dược mỹ phẩm phục hồi Skin Barrier', 'Giải pháp dược mỹ phẩm chuẩn y khoa giúp phục hồi và bảo vệ hàng rào da.', 'index,follow'),
('gioi-thieu', 'Giới thiệu DKD Bio Barrier', 'Tìm hiểu về DKD Bio Barrier, nền tảng khoa học da liễu và công nghệ màng sinh học.', 'index,follow'),
('san-pham', 'Sản phẩm DKD Bio Barrier', 'Khám phá các sản phẩm dược mỹ phẩm chăm sóc và phục hồi làn da.', 'index,follow'),
('cham-soc-da', 'Chăm sóc da cùng DKD Bio Barrier', 'Kiến thức và giải pháp chăm sóc da nhạy cảm, da khô và da tổn thương.', 'index,follow')
ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description);
