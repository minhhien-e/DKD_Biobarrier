-- Drop legacy voucher tables and create the new Promotion Engine schema.
DROP TABLE IF EXISTS saved_vouchers;
DROP TABLE IF EXISTS voucher_usages;
DROP TABLE IF EXISTS voucher_categories;
DROP TABLE IF EXISTS voucher_product_groups;
DROP TABLE IF EXISTS voucher_products;
DROP TABLE IF EXISTS vouchers;

CREATE TABLE IF NOT EXISTS promotions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    status ENUM('draft', 'active', 'paused', 'expired') NOT NULL DEFAULT 'draft',
    condition_operator ENUM('AND', 'OR') NOT NULL DEFAULT 'AND',
    priority INT NOT NULL DEFAULT 0,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    is_public TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_promotions_status_dates (status, starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promotion_coupons (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    promotion_id INT UNSIGNED NOT NULL,
    code VARCHAR(64) NOT NULL,
    max_uses INT UNSIGNED NULL,
    used_count INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_promotion_coupons_code (code),
    KEY idx_promotion_coupons_promotion (promotion_id),
    CONSTRAINT fk_promotion_coupons_promotion FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promotion_vouchers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    promotion_id INT UNSIGNED NOT NULL,
    type VARCHAR(50) NOT NULL,
    config JSON NOT NULL,
    max_discount_amount INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_promotion_vouchers_promotion (promotion_id),
    CONSTRAINT fk_promotion_vouchers_promotion FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promotion_conditions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    promotion_id INT UNSIGNED NOT NULL,
    type VARCHAR(64) NOT NULL,
    config JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_promotion_conditions_promotion (promotion_id),
    CONSTRAINT fk_promotion_conditions_promotion FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS promotion_usages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    promotion_id INT UNSIGNED NOT NULL,
    coupon_id INT UNSIGNED NULL,
    customer_key VARCHAR(64) NOT NULL,
    discount_amount INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('reserved', 'used', 'released') NOT NULL DEFAULT 'reserved',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_promotion_usages_promotion_status (promotion_id, status),
    KEY idx_promotion_usages_customer (promotion_id, customer_key, status),
    KEY idx_promotion_usages_order (order_id),
    CONSTRAINT fk_promotion_usages_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_promotion_usages_promotion FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE CASCADE,
    CONSTRAINT fk_promotion_usages_coupon FOREIGN KEY (coupon_id) REFERENCES promotion_coupons(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_promotion_snapshots (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    promotion_id INT UNSIGNED NULL,
    coupon_code VARCHAR(64) NOT NULL DEFAULT '',
    voucher_type VARCHAR(50) NOT NULL DEFAULT '',
    discount_amount INT UNSIGNED NOT NULL DEFAULT 0,
    shipping_discount_amount INT UNSIGNED NOT NULL DEFAULT 0,
    snapshot_payload JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_order_promotion_snapshots_order (order_id),
    CONSTRAINT fk_order_promotion_snapshots_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
