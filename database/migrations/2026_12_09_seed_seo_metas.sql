INSERT INTO seo_metas (page_key, title, description, robots)
VALUES
('home', 'DKD Bio Barrier - Dược mỹ phẩm phục hồi Skin Barrier', 'Giải pháp dược mỹ phẩm chuẩn y khoa giúp phục hồi và bảo vệ hàng rào da.', 'index,follow'),
('gioi-thieu', 'Giới thiệu DKD Bio Barrier', 'Tìm hiểu về DKD Bio Barrier, nền tảng khoa học da liễu và công nghệ màng sinh học.', 'index,follow'),
('san-pham', 'Sản phẩm DKD Bio Barrier', 'Khám phá các sản phẩm dược mỹ phẩm chăm sóc và phục hồi làn da.', 'index,follow'),
('cham-soc-da', 'Chăm sóc da cùng DKD Bio Barrier', 'Kiến thức và giải pháp chăm sóc da nhạy cảm, da khô và da tổn thương.', 'index,follow')
ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description);
