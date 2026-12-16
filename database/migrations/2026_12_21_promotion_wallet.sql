CREATE TABLE IF NOT EXISTS promotion_saved_vouchers (
    owner_hash CHAR(64) NOT NULL,
    promotion_id INT UNSIGNED NOT NULL,
    saved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (owner_hash, promotion_id),
    KEY idx_promo_saved_promotion (promotion_id),
    CONSTRAINT fk_promo_saved_promotion FOREIGN KEY (promotion_id) REFERENCES promotions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
