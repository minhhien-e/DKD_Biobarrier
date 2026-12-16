ALTER TABLE orders ADD voucher_snapshots JSON NULL;
ALTER TABLE voucher_usages
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (order_id,voucher_id),
    ADD discount_amount DECIMAL(15,2) NULL;
