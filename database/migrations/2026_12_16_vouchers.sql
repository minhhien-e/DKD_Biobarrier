CREATE TABLE vouchers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(64) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    type ENUM('percent','fixed') NOT NULL,
    value DECIMAL(15,2) NOT NULL,
    min_order_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    max_discount_amount DECIMAL(15,2),
    usage_limit INT UNSIGNED,
    customer_limit INT UNSIGNED,
    product_group_id INT UNSIGNED,
    starts_at DATETIME,
    ends_at DATETIME,
    active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE orders
    ADD subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    ADD shipping_fee DECIMAL(15,2) NOT NULL DEFAULT 0,
    ADD voucher_id INT UNSIGNED,
    ADD voucher_code VARCHAR(64),
    ADD voucher_name VARCHAR(150),
    ADD voucher_type VARCHAR(16),
    ADD voucher_value DECIMAL(15,2),
    ADD voucher_discount_amount DECIMAL(15,2) NOT NULL DEFAULT 0,
    ADD voucher_min_order_amount DECIMAL(15,2),
    ADD voucher_max_discount_amount DECIMAL(15,2);

UPDATE orders SET subtotal = total_amount;

CREATE TABLE voucher_usages (
    order_id INT UNSIGNED PRIMARY KEY,
    voucher_id INT UNSIGNED NOT NULL,
    customer_key VARCHAR(16) NOT NULL,
    status ENUM('reserved','used','released') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (voucher_id,status,customer_key),
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB;

CREATE TABLE payments (
    order_id INT UNSIGNED PRIMARY KEY,
    amount DECIMAL(15,2) NOT NULL,
    method VARCHAR(32) NOT NULL,
    status ENUM('pending','failed','paid','expired','cancelled','refunded') NOT NULL,
    transaction_code VARCHAR(100) UNIQUE,
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB;
