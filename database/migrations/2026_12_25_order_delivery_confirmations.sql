-- Thêm 2 mốc xác nhận giao/nhận 2 chiều: chỉ hoàn thành đơn khi cả Shop đã giao và Khách đã nhận
ALTER TABLE `orders`
    ADD COLUMN `admin_delivered_at` TIMESTAMP NULL DEFAULT NULL AFTER `stock_restored`,
    ADD COLUMN `customer_received_at` TIMESTAMP NULL DEFAULT NULL AFTER `admin_delivered_at`;
