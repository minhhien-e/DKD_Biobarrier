<?php
$action = '/dang-nhap';
$fields = [
    'email' => ['Email', 'email', 'username', $email],
    'password' => ['Mật khẩu', 'password', 'current-password', ''],
];
$other = '/dang-ky';
$otherLabel = 'Chưa có tài khoản? Đăng ký';
require __DIR__ . '/form.php';
