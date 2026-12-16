ALTER TABLE orders
    ADD COLUMN customer_id BIGINT UNSIGNED NULL AFTER idempotency_key,
    ADD KEY idx_orders_customer_id (customer_id),
    ADD CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL;
