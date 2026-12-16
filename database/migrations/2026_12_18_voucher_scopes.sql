ALTER TABLE vouchers
    ADD scope_mode ENUM('all','selected') NOT NULL DEFAULT 'all',
    ADD minimum_basis ENUM('order','eligible') NOT NULL DEFAULT 'order';

CREATE TABLE voucher_categories (
    voucher_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (voucher_id, category_id),
    INDEX (category_id, voucher_id),
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE voucher_products (
    voucher_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (voucher_id, product_id),
    INDEX (product_id, voucher_id),
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE voucher_product_groups (
    voucher_id INT UNSIGNED NOT NULL,
    product_group_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (voucher_id, product_group_id),
    INDEX (product_group_id, voucher_id),
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE CASCADE,
    FOREIGN KEY (product_group_id) REFERENCES product_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB;

UPDATE vouchers SET scope_mode='selected' WHERE product_group_id IS NOT NULL;
INSERT INTO voucher_product_groups (voucher_id, product_group_id)
SELECT v.id, g.id FROM vouchers v JOIN product_groups g ON g.id=v.product_group_id;
ALTER TABLE vouchers DROP COLUMN product_group_id;

-- NULL means no historical allocation was recorded.
ALTER TABLE order_items ADD voucher_discount_amount DECIMAL(15,2) NULL;
