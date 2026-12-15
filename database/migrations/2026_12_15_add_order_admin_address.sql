-- Tách địa chỉ đơn hàng thành:
-- 1. shipping_admin_address: Địa chỉ hành chính (VD: TP.HCM, Phường Bến Thành)
-- 2. shipping_address: Địa chỉ văn bản / chi tiết (VD: 123 Lê Lợi)

ALTER TABLE `orders`
    ADD COLUMN `shipping_admin_address` VARCHAR(255) NOT NULL DEFAULT '' AFTER `customer_email`;
