ALTER TABLE vouchers ADD is_public BOOLEAN NOT NULL DEFAULT FALSE;
CREATE TABLE saved_vouchers (
    owner_hash CHAR(64) CHARACTER SET ascii NOT NULL,
    voucher_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (owner_hash, voucher_id),
    FOREIGN KEY (voucher_id) REFERENCES vouchers(id) ON DELETE CASCADE
) ENGINE=InnoDB;
