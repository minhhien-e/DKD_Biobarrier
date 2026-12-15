<?php

/**
 * Cấu hình tỷ giá quy đổi tập trung từ giá gốc VND sang tiền tệ hiển thị theo ngôn ngữ.
 * Mọi tính toán, lưu đơn và đối soát ở Backend đều dùng VND.
 * Tỷ giá dưới đây chỉ dùng để hiển thị tham khảo trên giao diện.
 */
return [
    'base_currency' => 'VND',
    'currencies' => [
        'vi' => [
            'code' => 'VND',
            'symbol' => 'đ',
            'label' => 'VNĐ',
            'position' => 'suffix',
            'decimals' => 0,
            'decimal_sep' => ',',
            'thousands_sep' => '.',
            'rate_from_vnd' => 1.0, // 1 VND = 1 VND
        ],
        'en' => [
            'code' => 'USD',
            'symbol' => '$',
            'label' => 'USD',
            'position' => 'prefix',
            'decimals' => 2,
            'decimal_sep' => '.',
            'thousands_sep' => ',',
            'rate_from_vnd' => 1 / 25500, // 25,500 VND ≈ 1 USD
        ],
        'ja' => [
            'code' => 'JPY',
            'symbol' => '¥',
            'label' => 'JPY',
            'position' => 'prefix',
            'decimals' => 0,
            'decimal_sep' => '.',
            'thousands_sep' => ',',
            'rate_from_vnd' => 1 / 170, // 170 VND ≈ 1 JPY
        ],
    ],
];
