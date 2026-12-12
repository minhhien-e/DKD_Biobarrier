ALTER TABLE `seo_metas`
    MODIFY COLUMN `type` ENUM('product', 'category', 'news', 'page', 'news_category') NOT NULL DEFAULT 'page';

ALTER TABLE `seo_schema`
    MODIFY COLUMN `type` ENUM('product', 'category', 'news', 'page', 'news_category') NOT NULL;
