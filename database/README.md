# Cài đặt và nâng cấp database

Ứng dụng dùng PHP 8.3 với các extension pdo_mysql, mbstring, dom và fileinfo, cùng MySQL 8.

## Cài mới

Import [dkd_biobarrier.sql](dkd_biobarrier.sql) vào môi trường trống. File tạo database dkd_biobarrier và dữ liệu mẫu. Các câu DROP TABLE sẽ thay thế bảng hiện có nếu chạy lại trên cùng database.

## Nâng cấp dữ liệu hiện có

Sao lưu database rồi áp dụng các file còn thiếu trong [migrations](migrations) theo thứ tự tên file. Bắt đầu từ migration tiếp theo sau schema đang chạy. Kiểm tra cột và khóa ngoại nếu lịch sử migration được chạy thủ công.

Migration 2026_12_10_track_generated_seo_metadata.sql bổ sung cờ cho metadata tự sinh. Bản ghi đã tồn tại giữ giá trị đang lưu. Bản ghi mới được hệ thống sinh sẽ lấy canonical theo slug hiện tại. Thao tác lưu từ tab Metadata tạo bản tùy chỉnh.

## Kiểm thử

Đặt DB_HOST, DB_PORT, DB_NAME, DB_USER và DB_PASS trỏ đến database kiểm thử đã được khởi tạo hoặc nâng cấp. Từ thư mục gốc, chạy lệnh sau. Script tạo dữ liệu mẫu trong transaction và hoàn tác khi kết thúc.

~~~sh
php tests/regression.php
~~~
