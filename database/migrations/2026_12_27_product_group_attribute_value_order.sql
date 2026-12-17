-- Lưu thứ tự hiển thị các giá trị thuộc tính (theo attribute_groups.id) cho từng nhóm sản phẩm.

ALTER TABLE product_groups
    ADD COLUMN attribute_value_order JSON NULL AFTER attribute_key_order;
