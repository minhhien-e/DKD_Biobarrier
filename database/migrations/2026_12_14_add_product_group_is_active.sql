-- Thêm thuộc tính is_active cho product_groups để ẩn/hiện toàn bộ biến thể ngôn ngữ của sản phẩm cùng lúc
ALTER TABLE `product_groups`
    ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `price`,
    ADD KEY `idx_product_groups_is_active` (`is_active`);
