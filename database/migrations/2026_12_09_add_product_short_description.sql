ALTER TABLE products
    ADD COLUMN short_description VARCHAR(500) NOT NULL DEFAULT '' AFTER description;

UPDATE products
SET short_description = LEFT(REGEXP_REPLACE(description, '<[^>]+>', ''), 500)
WHERE short_description = '';
