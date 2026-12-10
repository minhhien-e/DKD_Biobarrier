ALTER TABLE `seo_metas`
    ADD COLUMN `type` ENUM('product', 'category', 'news', 'page') NOT NULL DEFAULT 'page' AFTER `id`,
    CHANGE COLUMN `page_key` `target_key` VARCHAR(150) NOT NULL,
    DROP INDEX `uq_seo_metas_page_key`,
    ADD UNIQUE KEY `uq_seo_metas_target` (`type`, `target_key`);
