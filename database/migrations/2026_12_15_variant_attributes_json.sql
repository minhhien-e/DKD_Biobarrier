-- Chuyển trường volume trên product_variants sang cột attributes (JSON) để dễ mở rộng nhiều thuộc tính (VD: {"Dung tích": "500ml"})

ALTER TABLE `product_variants`
    ADD COLUMN `attributes` JSON NULL AFTER `language_code`;

UPDATE `product_variants`
SET `attributes` = JSON_OBJECT('Dung tích', `volume`)
WHERE `volume` <> '';

ALTER TABLE `product_variants`
    DROP COLUMN `volume`;
