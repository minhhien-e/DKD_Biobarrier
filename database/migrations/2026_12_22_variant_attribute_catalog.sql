-- Tách thuộc tính sản phẩm thành 2 bảng chuẩn đa ngôn ngữ (giống product_groups + products):
-- 1. attribute_groups: đại diện cho 1 cặp thuộc tính dùng chung mọi ngôn ngữ (VD: Dung tích = 20ml)
-- 2. attributes: lưu bản dịch key & value theo từng ngôn ngữ (VI, EN, JA)

DROP TABLE IF EXISTS attribute;
DROP TABLE IF EXISTS attributes;
DROP TABLE IF EXISTS attribute_groups;

CREATE TABLE attribute_groups (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attributes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    group_id INT UNSIGNED NOT NULL,
    language_code VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    attr_key VARCHAR(120) NOT NULL,
    attr_value VARCHAR(255) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attributes_group_lang (group_id, language_code),
    UNIQUE KEY uq_attributes_lang_kv (language_code, attr_key, attr_value),
    KEY idx_attributes_group (group_id),
    CONSTRAINT fk_attributes_group FOREIGN KEY (group_id) REFERENCES attribute_groups(id) ON DELETE CASCADE,
    CONSTRAINT fk_attributes_lang FOREIGN KEY (language_code) REFERENCES languages(code) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
