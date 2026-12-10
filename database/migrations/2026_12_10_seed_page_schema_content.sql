INSERT INTO `site_contents` (`section_key`, `title`, `subtitle`, `paragraphs`, `quote`, `image`, `meta`, `is_visible`)
VALUES
    ('home_schema', '', '', '[]', '', '', '{}', 1),
    ('about_schema', '', '', '[]', '', '', '{}', 1)
ON DUPLICATE KEY UPDATE `section_key` = `section_key`;
