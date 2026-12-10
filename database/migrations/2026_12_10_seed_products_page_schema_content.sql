INSERT INTO `site_contents` (`section_key`, `title`, `subtitle`, `paragraphs`, `quote`, `image`, `meta`, `is_visible`)
VALUES ('products_schema', '', '', '[]', '', '', '{}', 1)
ON DUPLICATE KEY UPDATE `section_key` = `section_key`;
