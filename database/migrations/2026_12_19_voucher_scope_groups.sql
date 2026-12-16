-- Dọn bảng voucher_products (không phân biệt ngôn ngữ) và chuyển voucher_categories sang category_groups.
DROP TABLE IF EXISTS voucher_products;

DROP TABLE IF EXISTS voucher_categories;

CREATE TABLE voucher_categories (
    voucher_id INT UNSIGNED NOT NULL,
    category_group_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (voucher_id, category_group_id),
    INDEX (category_group_id, voucher_id),
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE CASCADE,
    FOREIGN KEY (category_group_id) REFERENCES category_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB;
