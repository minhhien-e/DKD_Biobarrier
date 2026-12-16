<?php
$action = '/dang-ky';
$fields = [
    'full_name' => ['Họ tên', 'text', 'name', $name],
    'email' => ['Email', 'email', 'email', $email],
    'password' => ['Mật khẩu (ít nhất 8 ký tự)', 'password', 'new-password', ''],
    'password_confirmation' => ['Xác nhận mật khẩu', 'password', 'new-password', ''],
];
$other = '/dang-nhap';
$otherLabel = 'Đã có tài khoản? Đăng nhập';
require __DIR__ . '/form.php';
