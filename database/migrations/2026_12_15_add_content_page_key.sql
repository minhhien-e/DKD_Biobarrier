ALTER TABLE `site_contents`
    ADD COLUMN `page_key` VARCHAR(100) NOT NULL DEFAULT '' AFTER `section_key`;

UPDATE `site_contents` SET `page_key` = CASE `section_key`
    WHEN 'about_us' THEN 'gioi-thieu'
    WHEN 'company_journey' THEN 'gioi-thieu'
    WHEN 'vision_mission' THEN 'gioi-thieu'
    WHEN 'core_values' THEN 'gioi-thieu'
    WHEN 'superior_formulas' THEN 'gioi-thieu'
    ELSE 'home'
END;

UPDATE `site_contents` SET `page_key` = 'home' WHERE `page_key` = '/';

CREATE INDEX `idx_site_contents_page_key` ON `site_contents` (`language_code`, `page_key`, `id`);
