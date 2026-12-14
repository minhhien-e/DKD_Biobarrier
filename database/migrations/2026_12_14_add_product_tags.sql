-- Thêm cột tags (JSON) lưu danh sách nhãn của từng sản phẩm, VD: ["hot", "new"]
ALTER TABLE `products`
    ADD COLUMN `tags` JSON NULL AFTER `slug`;

-- Chuyển dữ liệu cũ từ is_hot / is_new (nếu có) sang mảng JSON tags
UPDATE `products`
SET `tags` = CASE
    WHEN `is_hot` = 1 AND `is_new` = 1 THEN JSON_ARRAY('hot', 'new')
    WHEN `is_hot` = 1 THEN JSON_ARRAY('hot')
    WHEN `is_new` = 1 THEN JSON_ARRAY('new')
    ELSE JSON_ARRAY()
END
WHERE `tags` IS NULL;
