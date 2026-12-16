ALTER TABLE vouchers ADD discount_target ENUM('items','shipping','both') NOT NULL DEFAULT 'items';
ALTER TABLE orders
    ADD voucher_discount_target ENUM('items','shipping','both') NULL,
    ADD voucher_shipping_discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0;
UPDATE orders SET voucher_discount_target='items' WHERE voucher_id IS NOT NULL;
