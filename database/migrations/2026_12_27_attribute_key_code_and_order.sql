-- Bổ sung mã nhóm thuộc tính dùng chung mọi ngôn ngữ (key_code) trên attribute_groups
-- và thứ tự hiển thị nhóm thuộc tính (attribute_key_order) trên product_groups.

ALTER TABLE attribute_groups
    ADD COLUMN key_code VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NULL AFTER id,
    ADD KEY idx_attribute_groups_key_code (key_code);

ALTER TABLE product_groups
    ADD COLUMN attribute_key_order JSON NULL AFTER default_discount_percent;
