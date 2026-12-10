ALTER TABLE seo_metas
    ADD COLUMN is_generated TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active;
