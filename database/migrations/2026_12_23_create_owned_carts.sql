-- Run once, with cart writes paused, after the customer and variant migrations.
CREATE TABLE carts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NULL,
    guest_token_hash BINARY(32) NULL UNIQUE,
    status ENUM('active','merged','expired') NOT NULL DEFAULT 'active',
    expires_at DATETIME NULL,
    merged_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    active_customer_id BIGINT UNSIGNED GENERATED ALWAYS AS (IF(status='active',customer_id,NULL)) STORED UNIQUE,
    CONSTRAINT fk_carts_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
    CHECK ((customer_id IS NULL) <> (guest_token_hash IS NULL))
) ENGINE=InnoDB;

INSERT INTO carts (guest_token_hash, expires_at)
SELECT DISTINCT UNHEX(SHA2(cart_token,256)), NOW() + INTERVAL 30 DAY FROM cart_items;

ALTER TABLE cart_items ADD cart_id BIGINT UNSIGNED NULL;
UPDATE cart_items i JOIN carts c ON c.guest_token_hash = UNHEX(SHA2(i.cart_token,256))
SET i.cart_id = c.id;

CREATE TEMPORARY TABLE duplicates_cart_migration AS
SELECT cart_id, product_group_id, MIN(id) AS keep_id, SUM(quantity) AS total
FROM cart_items WHERE variant_group_id IS NULL
GROUP BY cart_id, product_group_id HAVING COUNT(*) > 1;
START TRANSACTION;
UPDATE cart_items i JOIN duplicates_cart_migration d ON i.id=d.keep_id SET i.quantity=d.total;
DELETE i FROM cart_items i JOIN duplicates_cart_migration d
ON i.cart_id=d.cart_id AND i.product_group_id=d.product_group_id
WHERE i.variant_group_id IS NULL AND i.id<>d.keep_id;
COMMIT;
DROP TEMPORARY TABLE duplicates_cart_migration;

ALTER TABLE cart_items
    DROP FOREIGN KEY fk_cart_items_product_group,
    DROP FOREIGN KEY fk_cart_items_variant_group,
    MODIFY cart_id BIGINT UNSIGNED NOT NULL,
    DROP INDEX uq_cart_items_token_product_variant,
    DROP COLUMN cart_token,
    ADD variant_key BIGINT GENERATED ALWAYS AS (IFNULL(variant_group_id,-1)) STORED,
    ADD UNIQUE KEY uq_cart_line (cart_id,product_group_id,variant_key),
    ADD CONSTRAINT fk_items_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE;
