-- Thêm cột sort_order cho product_groups để sắp xếp thứ tự hiển thị đồng bộ mọi ngôn ngữ
ALTER TABLE `product_groups`
    ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0 AFTER `is_active`,
    ADD KEY `idx_product_groups_sort_order` (`sort_order`);

-- Khởi tạo thứ tự ban đầu theo id hiện tại
UPDATE `product_groups` SET `sort_order` = `id` WHERE `sort_order` = 0;
