-- Đổi cột leads.type từ ENUM sang VARCHAR(100) để tái sử dụng form cho mọi chiến dịch/mục đích

ALTER TABLE `leads`
    MODIFY COLUMN `type` VARCHAR(100) NOT NULL DEFAULT 'newsletter';
