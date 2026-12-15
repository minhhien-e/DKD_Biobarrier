-- Chuyển giá sản phẩm từ product_groups sang từng bản dịch trên bảng products
-- để mỗi ngôn ngữ (VI: VNĐ, EN: USD, JA: JPY) lưu giá riêng.

ALTER TABLE `products`
    ADD COLUMN `price` DECIMAL(15,2) NOT NULL DEFAULT 0 AFTER `image`;

UPDATE `products` p
JOIN `product_groups` g ON g.`id` = p.`group_id`
SET p.`price` = g.`price`;
