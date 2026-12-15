-- ========================================================
-- DKD Biobarrier - Database Schema & Full Seed Data (MySQL 8+)
-- Import trực tiếp vào phpMyAdmin hoặc MySQL CLI
-- ========================================================

CREATE DATABASE IF NOT EXISTS `dkd_biobarrier`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `dkd_biobarrier`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `languages`;
CREATE TABLE IF NOT EXISTS `languages` (
    `code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `locale` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (`code`),
    CONSTRAINT `chk_languages_code` CHECK (REGEXP_LIKE(`code`, '^[a-z]{2,3}(-[a-z0-9]{2,8})*$', 'c')),
    CONSTRAINT `chk_languages_locale` CHECK (REGEXP_LIKE(`locale`, '^[a-z]{2,3}([-_][a-zA-Z0-9]{2,8})*$', 'c')),
    CONSTRAINT `chk_languages_name` CHECK (CHAR_LENGTH(TRIM(`name`)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `languages` (`code`, `name`, `locale`) VALUES
    ('vi', 'Tiếng Việt', 'vi_VN'),
    ('en', 'English', 'en_US'),
    ('ja', '日本語', 'ja_JP');


-- ========================================================
-- 1. BẢNG CATEGORIES (Danh mục chăm sóc da / sản phẩm)
-- ========================================================
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `category_groups`;
CREATE TABLE `category_groups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_id` INT UNSIGNED NOT NULL,
    `parent_id` INT UNSIGNED NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi',
    `description` TEXT NOT NULL,
    `short_description` VARCHAR(500) NOT NULL DEFAULT '',
    `image` VARCHAR(500) NOT NULL DEFAULT '',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_language_slug` (`language_code`, `slug`),
    KEY `idx_categories_parent_id` (`parent_id`),
    CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_categories_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    UNIQUE KEY `uq_categories_group_language` (`group_id`, `language_code`),
    CONSTRAINT `fk_categories_group` FOREIGN KEY (`group_id`) REFERENCES `category_groups` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `category_groups` (`id`) VALUES
(1),
(2),
(3);

INSERT INTO `categories` (`id`, `group_id`, `name`, `slug`, `description`, `image`) VALUES
(1, 1, 'Da nhạy cảm & mỏng yếu', 'da-nhay-cam', 'Tăng cường sức đề kháng, làm dịu tức thì các triệu chứng mẩn đỏ, kích ứng do nhiệt độ hoặc mỹ phẩm kém chất lượng.', 'assets/images/chamda.png'),
(2, 2, 'Da khô & thiếu ẩm', 'da-kho', 'Cấp ẩm chuyên sâu, khóa ẩm bền vững giúp khôi phục độ đàn hồi và mang lại làn da căng mịn tự nhiên.', 'assets/images/chamda.png'),
(3, 3, 'Da tổn thương sau liệu trình', 'da-phuc-hoi', 'Hỗ trợ phục hồi hàng rào bảo vệ da nhanh chóng, giảm nguy cơ tăng sắc tố sau các liệu trình thẩm mỹ.', 'assets/images/chamda.png');

-- ========================================================
-- 2. BẢNG PRODUCTS (Sản phẩm)
-- ========================================================
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `product_groups`;
CREATE TABLE `product_groups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sku` VARCHAR(100) NOT NULL DEFAULT '',
    `price` DECIMAL(12, 0) NOT NULL DEFAULT 0,
    `stock_quantity` INT UNSIGNED NOT NULL DEFAULT 100,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi',
    `short_description` TEXT NOT NULL,
    `description` TEXT NOT NULL,
    `image` VARCHAR(500) NOT NULL DEFAULT '',
    `is_new` TINYINT(1) NOT NULL DEFAULT 0,
    `is_hot` TINYINT(1) NOT NULL DEFAULT 0,
    `gallery` JSON NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_language_slug` (`language_code`, `slug`),
    KEY `idx_products_category_id` (`category_id`),
    CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_products_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    UNIQUE KEY `uq_products_group_language` (`group_id`, `language_code`),
    CONSTRAINT `fk_products_group` FOREIGN KEY (`group_id`) REFERENCES `product_groups` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `product_groups` (`id`, `sku`, `price`) VALUES
(1, 'DKD-SRM-01', 300000),
(2, 'DKD-CRM-02', 450000),
(3, 'DKD-CLN-03', 280000),
(4, 'DKD-ESS-04', 795000);

INSERT INTO `products` (`id`, `group_id`, `category_id`, `name`, `slug`, `short_description`, `description`, `image`, `is_new`, `is_hot`, `gallery`) VALUES
(1, 1, 1, 'Serum làm sáng da dành cho da nhạy cảm', 'serum-lam-sang-da-nhay-cam', 'Hỗ trợ làm sáng đều màu da và củng cố hàng rào bảo vệ da tự nhiên.', 'Hỗ trợ làm sáng đều màu da và củng cố hàng rào bảo vệ da tự nhiên.', 'assets/images/product.png', 0, 1, '["assets/images/product.png","assets/images/chamda.png","assets/images/about.png","assets/images/product.png","assets/images/chamda.png"]'),
(2, 2, 1, 'Kem dưỡng phục hồi màng sinh học Bio Barrier', 'kem-duong-phuc-hoi-bio-barrier', 'Cấp ẩm chuyên sâu, làm dịu tức thì làn da mỏng yếu và kích ứng.', 'Cấp ẩm chuyên sâu, làm dịu tức thì làn da mỏng yếu và kích ứng.', 'assets/images/product.png', 1, 0, '["assets/images/product.png","assets/images/about.png","assets/images/chamda.png","assets/images/product.png"]'),
(3, 3, 2, 'Sữa rửa mặt cân bằng pH cho da nhạy cảm', 'sua-rua-mat-can-bang-ph', 'Làm sạch dịu nhẹ không gây khô căng, bảo vệ lớp màng ẩm tự nhiên.', 'Làm sạch dịu nhẹ không gây khô căng, bảo vệ lớp màng ẩm tự nhiên.', 'assets/images/product.png', 1, 1, '["assets/images/product.png","assets/images/chamda.png","assets/images/about.png"]'),
(4, 4, 3, 'Tinh chất tái tạo phục hồi sau liệu trình DKD', 'tinh-chat-tai-tao-phuc-hoi-dkd', 'Công thức sinh học giúp làm dịu nhanh, rút ngắn thời gian phục hồi da sau xâm lấn và tăng cường độ bền màng lipid.', 'Công thức sinh học giúp làm dịu nhanh, rút ngắn thời gian phục hồi da sau xâm lấn và tăng cường độ bền màng lipid.', 'assets/images/product.png', 1, 1, '["assets/images/product.png","assets/images/about.png","assets/images/chamda.png"]');

-- ========================================================
-- 3. BẢNG NEWS (Blog làm đẹp / Tin tức)
-- ========================================================
DROP TABLE IF EXISTS `news`;
DROP TABLE IF EXISTS `news_categories`;
DROP TABLE IF EXISTS `news_category_groups`;
CREATE TABLE `news_category_groups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `news_categories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_id` INT UNSIGNED NOT NULL,
    `parent_id` INT UNSIGNED NULL,
    `name` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi',
    `description` TEXT NOT NULL,
    `image` VARCHAR(500) NOT NULL DEFAULT '',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_news_categories_language_slug` (`language_code`, `slug`),
    KEY `idx_news_categories_parent_id` (`parent_id`),
    CONSTRAINT `fk_news_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `news_categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_news_categories_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    UNIQUE KEY `uq_news_categories_group_language` (`group_id`, `language_code`),
    CONSTRAINT `fk_news_categories_group` FOREIGN KEY (`group_id`) REFERENCES `news_category_groups` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `news_groups`;
CREATE TABLE `news_groups` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `news` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `group_id` INT UNSIGNED NOT NULL,
    `category_id` INT UNSIGNED NULL,
    `title` VARCHAR(500) NOT NULL,
    `slug` VARCHAR(255) NOT NULL,
    `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi',
    `description` TEXT NOT NULL,
    `content` LONGTEXT NOT NULL,
    `image` VARCHAR(500) NOT NULL DEFAULT '',
    `published_at` VARCHAR(100) NOT NULL DEFAULT '',
    `location` VARCHAR(150) NOT NULL DEFAULT '',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_news_language_slug` (`language_code`, `slug`),
    KEY `idx_news_category_id` (`category_id`),
    CONSTRAINT `fk_news_article_category` FOREIGN KEY (`category_id`) REFERENCES `news_categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_news_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE RESTRICT ON DELETE RESTRICT,
    UNIQUE KEY `uq_news_group_language` (`group_id`, `language_code`),
    CONSTRAINT `fk_news_group` FOREIGN KEY (`group_id`) REFERENCES `news_groups` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `news_groups` (`id`) VALUES
(1),
(2),
(3),
(4);

INSERT INTO `news` (`id`, `group_id`, `title`, `slug`, `description`, `content`, `image`, `published_at`, `location`) VALUES
(1, 1, 'Nhà sáng lập DKD đã được vinh danh trong Top 5 tác giả sáng tạo tại chương trình IPSTAR 2025.', 'ipstar-2025', 'Tại lễ kỷ niệm 10 năm thành lập Hiệp hội Nhà sáng chế Việt Nam, nhà sáng lập DKD – Đào Thị Kim Dung – đã được vinh danh là một trong 5 tác giả có sáng chế xuất sắc nhất tại IPSTAR 2025. Sự kiện diễn ra trong bối cảnh Việt Nam đang hướng tới Techfest 2025, đồng thời lan tỏa tinh thần đổi mới sáng tạo theo tinh thần của Nghị quyết 57-NQ.', 'Tại lễ kỷ niệm 10 năm thành lập Hiệp hội Nhà sáng chế Việt Nam, nhà sáng lập DKD Bio Barrier – Mrs. Đào Thị Kim Dung – đã xuất sắc góp mặt trong Top 5 tác giả sáng tạo tiêu biểu tại chương trình IPSTAR 2025 nhờ các công trình nghiên cứu ứng dụng công nghệ sinh học phục hồi màng bảo vệ da.', 'assets/images/chamda.png', '22 tháng 11, 2025', 'TP Hồ Chí Minh'),
(2, 2, 'Bí quyết phục hồi hàng rào bảo vệ da (Skin Barrier) hiệu quả tại nhà', 'hang-rao-sinh-hoc', 'Hiểu đúng về cấu trúc màng sinh học tự nhiên giúp bạn lựa chọn quy trình chăm sóc da chuẩn y khoa, giảm thiểu kích ứng và tăng cường sức đề kháng cho làn da trước tác động của môi trường.', 'Hàng rào bảo vệ da đóng vai trò như lớp khiên sinh học giúp giữ ẩm và ngăn chặn tác nhân gây hại từ môi trường. Việc tối giản quy trình, ưu tiên sản phẩm cân bằng pH và bổ sung lipid sinh học là chìa khóa giúp da nhanh chóng phục hồi.', 'assets/images/chamda.png', '15 tháng 12, 2025', 'TP Hồ Chí Minh'),
(3, 3, 'Workshop chuyển hóa Lipid và ứng dụng công nghệ sinh học trong chăm sóc da chuyên sâu.', 'workshop-chuyen-hoa-lipid', 'Sự kiện quy tụ các chuyên gia da liễu và chủ Spa/Clinic chia sẻ giải pháp khoa học giúp tối ưu hiệu quả điều trị và phục hồi da an toàn, bền vững.', 'Chương trình Workshop mang đến góc nhìn khoa học chuyên sâu về cơ chế chuyển hóa Lipid và ứng dụng thực tiễn của công nghệ màng sinh học Bio-Barrier tại các phòng khám da liễu và Spa chuyên nghiệp.', 'assets/images/chamda.png', '05 tháng 01, 2026', 'Hà Nội'),
(4, 4, 'Phân biệt các hoạt chất tái tạo da an toàn và lưu ý khi sử dụng', 'hoat-chat-tai-tao-da', 'Hướng dẫn nhận biết các hoạt chất phục hồi lành tính, không gây bào mòn da và cách kết hợp vào liệu trình chăm sóc da hàng ngày.', 'Lựa chọn đúng hoạt chất tái tạo giúp cải thiện kết cấu da mà không làm suy yếu lớp màng ẩm tự nhiên. Cần ưu tiên các hoạt chất sinh học tinh khiết và tuân thủ tần suất sử dụng theo tư vấn chuyên gia.', 'assets/images/about.png', '18 tháng 01, 2026', 'TP Hồ Chí Minh');

-- ========================================================
-- 4. BẢNG REVIEWS (Đánh giá khách hàng)
-- ========================================================
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `product_id` INT UNSIGNED NULL,
    `author` VARCHAR(150) NOT NULL,
    `customer_type` VARCHAR(200) NOT NULL DEFAULT '',
    `avatar` VARCHAR(500) NOT NULL DEFAULT '',
    `image` VARCHAR(500) NOT NULL DEFAULT '',
    `content` TEXT NOT NULL,
    `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reviews_product_id` (`product_id`),
    CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `reviews` (`id`, `author`, `customer_type`, `avatar`, `image`, `content`, `rating`) VALUES
(1, 'Chị Trần Thu Thảo', 'Dịch vụ phục hồi da nhạy cảm', 'assets/images/chamda.png', '', 'Da mình thuộc dạng cực kỳ nhạy cảm, cứ đổi thời tiết là mẩn đỏ và châm chích. Sau khi được chuyên gia DKD Bio Barrier tư vấn liệu trình phục hồi và dùng serum chuyên sâu, lớp màng bảo vệ da khỏe lên thấy rõ, không còn bị kích ứng nữa.', 5),
(2, 'Chị Lê Minh Châu', 'Chủ chuỗi Clinic & Spa đối tác', 'assets/images/chamda.png', '', 'Là chủ một Spa nhỏ, việc tìm kiếm dòng dược mỹ phẩm chuẩn y khoa để kết hợp vào liệu trình cho khách là điều tôi quan tâm nhất. Các sản phẩm của DKD Bio Barrier mang lại hiệu quả thấy rõ sau vài tuần, khách hàng của bên mình rất chuộng và quay lại thường xuyên.', 5),
(3, 'Chị Nguyễn Thị Hạnh', 'Nhân viên văn phòng', 'assets/images/chamda.png', '', 'Từng dùng nhầm kem trộn khiến da bị mỏng yếu và nổi gân máu, mình rất tự ti. Nhờ biết đến dòng sản phẩm tái tạo màng sinh học của DKD, da mình đã dày khỏe trở lại, độ ẩm được duy trì rất tốt suốt cả ngày.', 5),
(4, 'Chị Hoàng Thanh Vân', 'Khách hàng dòng chống lão hóa', 'assets/images/chamda.png', '', 'Chất serum thẩm thấu cực nhanh, không gây bết dính và cấp ẩm sâu đúng như cam kết. Dùng một thời gian thấy nếp nhăn vùng khóe miệng mờ đi, da căng bóng và đàn hồi hơn rất nhiều. Rất đáng tiền.', 5);

-- ========================================================
-- 5. BẢNG SITE_CONTENTS (Nội dung tĩnh toàn website)
-- ========================================================
DROP TABLE IF EXISTS `site_contents`;
CREATE TABLE `site_contents` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `section_key` VARCHAR(100) NOT NULL,
    `page_key` VARCHAR(100) NOT NULL DEFAULT '',
    `language_code` VARCHAR(35) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'vi',
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `subtitle` VARCHAR(255) NOT NULL DEFAULT '',
    `paragraphs` JSON NULL,
    `quote` TEXT NOT NULL DEFAULT (''),
    `image` VARCHAR(500) NOT NULL DEFAULT '',
    `meta` JSON NULL,
    `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_site_contents_language_key` (`language_code`, `section_key`),
    CONSTRAINT `fk_site_contents_language` FOREIGN KEY (`language_code`) REFERENCES `languages` (`code`) ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `site_contents` (`section_key`, `title`, `subtitle`, `paragraphs`, `quote`, `image`, `meta`, `is_visible`) VALUES
('home_schema', '', '', '[]', '', '', '{}', 1),
('about_schema', '', '', '[]', '', '', '{}', 1),
('products_schema', '', '', '[]', '', '', '{}', 1),
('hero_banner', 'DKD Bio Barrier', 'Giải pháp dược mỹ phẩm chuẩn y khoa phục hồi màng sinh học tự nhiên của làn da.', '[]', '', 'assets/images/banner.png', '{"buttonText":"Khám phá sản phẩm","buttonUrl":"/san-pham"}', 1),

('about_us', 'Về DKD Bio Barrier', 'Khoa học da liễu & Màng sinh học tự nhiên',
 '["DKD Bio Barrier được xây dựng với nền tảng khoa học vững chắc về da liễu và sinh học da. Chúng tôi không chỉ cung cấp các sản phẩm bôi thoa thông thường mà mang đến giải pháp toàn diện giúp tái tạo, củng cố và bảo vệ màng sinh học (Skin Barrier) tự nhiên của cơ thể.","Với hệ thống phòng thí nghiệm hiện đại, nguyên liệu tinh khiết chọn lọc và sự đồng hành của đội ngũ chuyên gia, bác sĩ da liễu hàng đầu, DKD Bio Barrier cam kết mang đến những sản phẩm đạt chuẩn y khoa, an toàn tuyệt đối và phù hợp với đặc thù làn da người Việt."]',
 '“ Tôi tin rằng khoa học dược phẩm không chỉ đơn thuần là về công thức và phân tử mà còn là về việc hiểu cơ thể con người và tạo điều kiện cho nó tự chữa lành. ”',
 'assets/images/about.png',
 '{"authorName":"MRS. ĐÀO THỊ KIM DUNG","authorRole":"Nhà nghiên cứu & Chuyên gia trong lĩnh vực da"}', 1),

('skin_care_values', '', '', '[]', '', '',
 '{"items":[{"icon":"assets/images/icons/global-network.svg","title":"PHỤC HỒI SINH HỌC\\n(BIO-BARRIER)"},{"icon":"assets/images/icons/laboratory-microscope.svg","title":"NGHIÊN CỨU Y KHOA\\nCHUYÊN SÂU"},{"icon":"assets/images/icons/laboratory-test-tube.svg","title":"NGUYÊN LIỆU TINH KHIẾT\\nAN TOÀN"},{"icon":"assets/images/icons/skin-protection.svg","title":"BẢO VỆ HÀNG RÀO DA\\nTOÀN DIỆN"}]}', 1),

('newsletter_register', '', '', '[]', '', 'assets/images/background_form.png',
 '{"imageUrl":"/workshop"}', 1),

('patents', '', '', '[]', '', '',
 '{"items":[{"image":"assets/images/certificate.png","title":"Bằng độc quyền sáng chế 1"},{"image":"assets/images/certificate.png","title":"Bằng độc quyền sáng chế 2"},{"image":"assets/images/certificate.png","title":"Bằng độc quyền sáng chế 3"},{"image":"assets/images/certificate.png","title":"Bằng độc quyền sáng chế 4"},{"image":"assets/images/certificate.png","title":"Bằng độc quyền sáng chế 5"}]}', 1),

('company_information', 'Công ty DKD Bio Barrier', 'THÔNG TIN LIÊN HỆ', '[]', '', 'assets/images/logo.png',
 '{"address":{"text":"Địa chỉ: 73 Nguyễn Thị Nhung, Khu đô thị Vạn Phúc, QL 13, P. Hiệp Bình, TP HCM","icon":"assets/images/icons/location.svg","url":""},"hotline":{"text":"Hotline: 0911 87 13 13","icon":"assets/images/icons/phone.svg","url":"tel:0911871313"},"email":{"text":"thedung.pham82@gmail.com","icon":"assets/images/icons/mail.svg","url":"mailto:thedung.pham82@gmail.com"},"socials":[{"title":"Facebook","icon":"assets/images/icons/facebook.svg","url":"https://facebook.com"},{"title":"Messenger","icon":"assets/images/icons/facebook.svg","url":"https://m.me"},{"title":"Instagram","icon":"assets/images/icons/facebook.svg","url":"https://instagram.com"},{"title":"TikTok","icon":"assets/images/icons/facebook.svg","url":"https://tiktok.com"},{"title":"YouTube","icon":"assets/images/icons/facebook.svg","url":"https://youtube.com"},{"title":"Zalo","icon":"assets/images/icons/facebook.svg","url":"https://zalo.me"}],"mapEmbedUrl":"https://www.google.com/maps?q=73+Nguyen+Thi+Nhung,+Khu+do+thi+Van+Phuc,+TP+HCM&output=embed","copyright":"Copyright ©2026 DKD Bio Barrier. All Right Reserved."}', 1),

('navigation_menu', 'Menu chính', '', '[]', '', '',
 '{"items":[{"url":"/","name":"Trang chủ","isParent":false,"visible":true},{"url":"/gioi-thieu","name":"Giới thiệu","isParent":false,"visible":true},{"url":"/san-pham","name":"Sản phẩm","isParent":true,"visible":true,"dynamicChildren":"categories"},{"url":"/cham-soc-da","name":"Chăm sóc da","isParent":false,"visible":true},{"url":"/blog-lam-dep","name":"Blog làm đẹp","isParent":false,"visible":true},{"url":"/lien-he","name":"Liên hệ","isParent":false,"visible":true}]}', 1),

('company_journey', '', '', '[]', '', '',
 '{"milestones":[{"year":"2026","title":"Vạn sự khởi đầu nan","paragraphs":["Bước sang năm 2026, DKD Bio Barrier chính thức bước vào giai đoạn tăng trưởng toàn diện, mở rộng hệ sinh thái dược mỹ phẩm chuẩn y khoa và đẩy mạnh chuỗi chuyển giao công nghệ sinh học độc quyền cho mạng lưới các phòng khám da liễu, Spa chuyên sâu trên toàn quốc.","DKD Bio Barrier tiếp tục khẳng định vị thế tiên phong trong lĩnh vực nghiên cứu và phục hồi hàng rào sinh học tự nhiên của làn da người Việt."],"image":"assets/images/chamda.png"},{"year":"1999","title":"Đặt nền móng nghiên cứu","paragraphs":["Khởi đầu từ niềm đam mê với sinh học da và dược phẩm, những nghiên cứu đầu tiên về cơ chế tự phục hồi của màng sinh học da được ấp ủ và triển khai."],"image":"assets/images/about.png"},{"year":"2000","title":"Thử nghiệm công thức đầu tiên","paragraphs":["Hoàn thiện các công thức thử nghiệm đầu tiên tập trung vào tính an toàn, độ tinh khiết cao và khả năng tương thích với làn da nhạy cảm."],"image":"assets/images/chamda.png"},{"year":"2002","title":"Hợp tác chuyên gia da liễu","paragraphs":["Kết nối cùng đội ngũ bác sĩ và chuyên gia da liễu để kiểm chứng hiệu quả lâm sàng trên nhiều tình trạng da khác nhau."],"image":"assets/images/about.png"},{"year":"2003","title":"Chuẩn hóa quy trình phòng lab","paragraphs":["Đầu tư hệ thống thiết bị phân tích hiện đại, chuẩn hóa quy trình kiểm định chất lượng nguyên liệu đầu vào."],"image":"assets/images/chamda.png"},{"year":"2012","title":"Đột phá công nghệ sinh học","paragraphs":["Ứng dụng thành công công nghệ sinh học vào phục hồi hàng rào bảo vệ da (Skin Barrier), mở ra hướng đi mới cho dược mỹ phẩm Việt."],"image":"assets/images/about.png"},{"year":"2021","title":"Ra mắt hệ sinh thái DKD","paragraphs":["Chính thức giới thiệu bộ sản phẩm phục hồi màng sinh học DKD Bio Barrier, nhận được sự tin tưởng từ các Spa và Clinic."],"image":"assets/images/chamda.png"},{"year":"2023","title":"Mở rộng mạng lưới đối tác","paragraphs":["Đồng hành cùng hàng trăm Spa, phòng khám da liễu trên toàn quốc thông qua các chương trình đào tạo và chuyển giao liệu trình."],"image":"assets/images/about.png"},{"year":"2024","title":"Sở hữu bằng độc quyền sáng chế","paragraphs":["Ghi dấu ấn với các bằng độc quyền sáng chế về phương pháp và chế phẩm chăm sóc da ứng dụng công nghệ sinh học."],"image":"assets/images/certificate.png"},{"year":"2025","title":"Vinh danh tại IPSTAR 2025","paragraphs":["Nhà sáng lập DKD – Mrs. Đào Thị Kim Dung – được vinh danh trong Top 5 tác giả có sáng chế xuất sắc nhất tại IPSTAR 2025."],"image":"assets/images/chamda.png"}]}', 1),

('vision_mission', '', '', '[]', '', '',
 '{"items":[{"title":"Tầm nhìn","icon":"assets/images/icons/global-network.svg","image":"assets/images/chamda.png","paragraphs":["“Trở thành thương hiệu dược mỹ phẩm và chuyển giao công nghệ sinh học hàng đầu tại Việt Nam, tiên phong trong lĩnh vực phục hồi màng bảo vệ da (Skin Barrier) đạt tiêu chuẩn y khoa quốc tế.”","“Xây dựng hệ sinh thái chăm sóc da toàn diện, kết nối chặt chẽ giữa chuyên gia da liễu, hệ thống clinic và người tiêu dùng để kiến tạo chuẩn mực mới về làn da khỏe đẹp từ gốc.”"]},{"title":"Sứ mệnh","icon":"assets/images/icons/global-network.svg","image":"assets/images/about.png","paragraphs":["DKD Bio Barrier sứ mệnh mang đến những giải pháp dược mỹ phẩm chuẩn y khoa tiên tiến nhất, giúp tái tạo và củng cố toàn diện màng sinh học tự nhiên của làn da. Chúng tôi cam kết đồng hành cùng các phòng khám da liễu và hệ thống clinic trên hành trình khôi phục làn da khỏe mạnh, an toàn và bền vững cho phụ nữ Việt."]}]}', 1),

('core_values', '', '', '[]', '', '',
 '{"items":[{"icon":"assets/images/icons/laboratory-test-tube.svg","title":"Khoa Học Y Khoa","description":"Mọi công thức và sản phẩm đều được nghiên cứu, kiểm nghiệm lâm sàng nghiêm ngặt bởi đội ngũ chuyên gia da liễu hàng đầu."},{"icon":"assets/images/icons/global-network.svg","title":"Tái Tạo Sinh Học","description":"Tập trung phục hồi tận gốc lớp màng lipid tự nhiên, tăng sức đề kháng mạnh mẽ cho các dòng da mỏng yếu, nhạy cảm."},{"icon":"assets/images/icons/skin-protection.svg","title":"An Toàn Tối Đa","description":"Sử dụng hoạt chất tinh khiết nồng độ cao, không chứa hương liệu hay tạp chất gây kích ứng, thích hợp cho da tổn thương."},{"icon":"assets/images/icons/laboratory-microscope.svg","title":"Đồng Hành Chuyên Sâu","description":"Cung cấp phác đồ điều trị cá nhân hóa và chuyển giao công nghệ chuyên nghiệp cho mạng lưới Spa/Clinic đối tác."}]}', 1),

('superior_formulas', '', '', '[]', '', '',
 '{"items":[{"icon":"assets/images/icons/global-network.svg","title":"Công Nghệ Bio-Barrier","description":"Phức hợp hoạt chất sinh học độc quyền giúp mô phỏng và củng cố màng lipid tự nhiên, khóa ẩm đa tầng và bảo vệ da trước tia UV, ô nhiễm."},{"icon":"assets/images/icons/global-network.svg","title":"Hoạt Chất Đa Tầng","description":"Kết hợp các dưỡng chất vi nang thẩm thấu sâu vào lớp hạ bì, kích thích quá trình tái tạo tế bào mới và làm dịu nhanh các vùng da mẩn đỏ, kích ứng."},{"icon":"assets/images/icons/global-network.svg","title":"Cân Bằng Microbiome","description":"Nuôi dưỡng hệ vi sinh có lợi trên bề mặt da, kiểm soát bã nhờn hiệu quả, ngăn ngừa vi khuẩn gây mụn và duy trì độ pH ổn định từ 5.5."}]}', 1);

UPDATE `site_contents` SET `page_key` = CASE `section_key`
    WHEN 'about_schema' THEN 'gioi-thieu'
    WHEN 'about_us' THEN 'gioi-thieu'
    WHEN 'company_journey' THEN 'gioi-thieu'
    WHEN 'vision_mission' THEN 'gioi-thieu'
    WHEN 'core_values' THEN 'gioi-thieu'
    WHEN 'superior_formulas' THEN 'gioi-thieu'
    WHEN 'products_schema' THEN 'san-pham'
    ELSE 'home'
END;

-- ========================================================
-- 6. BẢNG LEADS (Khách hàng đăng ký nhận tin & tư vấn sản phẩm)
-- ========================================================
DROP TABLE IF EXISTS `leads`;
CREATE TABLE `leads` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` ENUM('newsletter', 'product_consultation') NOT NULL DEFAULT 'newsletter',
    `fullname` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(30) NOT NULL,
    `email` VARCHAR(150) NOT NULL DEFAULT '',
    `description` TEXT NOT NULL,
    `product_id` INT UNSIGNED NULL,
    `status` ENUM('new', 'contacted', 'closed') NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_leads_product_id` (`product_id`),
    CONSTRAINT `fk_leads_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `leads` (`id`, `type`, `fullname`, `phone`, `email`, `description`, `product_id`, `status`) VALUES
(1, 'product_consultation', 'Nguyễn Minh Anh', '0909123456', 'minhanh@example.com', 'Cần tư vấn liệu trình phục hồi cho da nhạy cảm dễ đỏ rát.', 1, 'new'),
(2, 'newsletter', 'Trần Thị Lan', '0918765432', 'lan.tran@example.com', 'Đăng ký nhận thông tin workshop và ưu đãi mới nhất từ DKD.', NULL, 'contacted');

-- ========================================================
-- 7. BẢNG SEO_METAS (SEO Metadata theo page / entity)
-- ========================================================
DROP TABLE IF EXISTS `seo_metas`;
CREATE TABLE `seo_metas` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` ENUM('product', 'category', 'news', 'page', 'news_category') NOT NULL DEFAULT 'page',
    `target_key` VARCHAR(150) NOT NULL,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `description` VARCHAR(320) NOT NULL DEFAULT '',
    `keywords` VARCHAR(500) NOT NULL DEFAULT '',
    `canonical_url` VARCHAR(500) NOT NULL DEFAULT '',
    `robots` VARCHAR(100) NOT NULL DEFAULT 'index,follow',
    `og_title` VARCHAR(255) NOT NULL DEFAULT '',
    `og_description` VARCHAR(320) NOT NULL DEFAULT '',
    `og_image` VARCHAR(500) NOT NULL DEFAULT '',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_generated` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_seo_metas_target` (`type`, `target_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `seo_metas` (`type`, `target_key`, `title`, `description`, `robots`, `og_title`, `og_description`, `is_active`) VALUES
('page', 'home', 'DKD Bio Barrier - Dược mỹ phẩm phục hồi Skin Barrier', 'Giải pháp dược mỹ phẩm chuẩn y khoa giúp phục hồi và bảo vệ hàng rào da.', 'index,follow', 'DKD Bio Barrier', 'Giải pháp dược mỹ phẩm chuẩn y khoa giúp phục hồi và bảo vệ hàng rào da.', 1),
('page', 'gioi-thieu', 'Giới thiệu DKD Bio Barrier', 'Tìm hiểu về DKD Bio Barrier, nền tảng khoa học da liễu và công nghệ màng sinh học.', 'index,follow', 'Giới thiệu DKD Bio Barrier', 'Tìm hiểu về DKD Bio Barrier, nền tảng khoa học da liễu và công nghệ màng sinh học.', 1),
('page', 'san-pham', 'Sản phẩm DKD Bio Barrier', 'Khám phá các sản phẩm dược mỹ phẩm chăm sóc và phục hồi làn da.', 'index,follow', 'Sản phẩm DKD Bio Barrier', 'Khám phá các sản phẩm dược mỹ phẩm chăm sóc và phục hồi làn da.', 1),
('category', '1', 'Da nhạy cảm & mỏng yếu - DKD Biobarrier', 'Tăng cường sức đề kháng, làm dịu tức thì các triệu chứng mẩn đỏ, kích ứng.', 'index,follow', 'Da nhạy cảm & mỏng yếu', 'Tăng cường sức đề kháng, làm dịu tức thì các triệu chứng mẩn đỏ, kích ứng.', 1),
('category', '2', 'Da khô & thiếu ẩm - DKD Biobarrier', 'Cấp ẩm chuyên sâu, khóa ẩm bền vững giúp khôi phục độ đàn hồi và làn da căng mịn.', 'index,follow', 'Da khô & thiếu ẩm', 'Cấp ẩm chuyên sâu, khóa ẩm bền vững giúp khôi phục độ đàn hồi và làn da căng mịn.', 1),
('category', '3', 'Da tổn thương sau liệu trình - DKD Biobarrier', 'Hỗ trợ phục hồi hàng rào bảo vệ da nhanh chóng, giảm nguy cơ tăng sắc tố.', 'index,follow', 'Da tổn thương sau liệu trình', 'Hỗ trợ phục hồi hàng rào bảo vệ da nhanh chóng, giảm nguy cơ tăng sắc tố.', 1),
('product', '1', 'Serum làm sáng da dành cho da nhạy cảm - DKD Biobarrier', 'Hỗ trợ làm sáng đều màu da và củng cố hàng rào bảo vệ da tự nhiên.', 'index,follow', 'Serum làm sáng da dành cho da nhạy cảm', 'Hỗ trợ làm sáng đều màu da và củng cố hàng rào bảo vệ da tự nhiên.', 1),
('product', '2', 'Kem dưỡng phục hồi màng sinh học Bio Barrier - DKD Biobarrier', 'Cấp ẩm chuyên sâu, làm dịu tức thì làn da mỏng yếu và kích ứng.', 'index,follow', 'Kem dưỡng phục hồi màng sinh học Bio Barrier', 'Cấp ẩm chuyên sâu, làm dịu tức thì làn da mỏng yếu và kích ứng.', 1),
('product', '3', 'Sữa rửa mặt cân bằng pH cho da nhạy cảm - DKD Biobarrier', 'Làm sạch dịu nhẹ không gây khô căng, bảo vệ lớp màng ẩm tự nhiên.', 'index,follow', 'Sữa rửa mặt cân bằng pH cho da nhạy cảm', 'Làm sạch dịu nhẹ không gây khô căng, bảo vệ lớp màng ẩm tự nhiên.', 1),
('product', '4', 'Tinh chất tái tạo phục hồi sau liệu trình DKD - DKD Biobarrier', 'Công thức sinh học giúp làm dịu nhanh, rút ngắn thời gian phục hồi da sau xâm lấn.', 'index,follow', 'Tinh chất tái tạo phục hồi sau liệu trình DKD', 'Công thức sinh học giúp làm dịu nhanh, rút ngắn thời gian phục hồi da sau xâm lấn.', 1);

-- ========================================================
-- 8. BẢNG SEO_SCHEMA (JSON-LD tùy chỉnh theo page / entity)
-- ========================================================
DROP TABLE IF EXISTS `seo_schema`;
CREATE TABLE `seo_schema` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` ENUM('product', 'category', 'news', 'page', 'news_category') NOT NULL,
    `target_key` VARCHAR(190) COLLATE utf8mb4_bin NOT NULL COMMENT 'Page key for pages, entity ID for other types',
    `json_ld` LONGTEXT NOT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_seo_schema_target` (`type`, `target_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
