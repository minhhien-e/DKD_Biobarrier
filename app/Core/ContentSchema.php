<?php

/**
 * Schema khai báo cấu trúc cho từng mục nội dung tĩnh (mở rộng chỉ cần thêm 1 mục ở đây).
 * Hỗ trợ các loại field: text, textarea, paragraphs, image, boolean, number, list.
 */
class ContentSchema
{
    public const HOME_SCHEMA_KEY = 'home_schema';

    public static function schemaPages(): array
    {
        return [
            HOME_PAGE_KEY => ['label' => 'Trang chủ', 'path' => '/', 'section' => self::HOME_SCHEMA_KEY, 'imageSection' => 'hero_banner', 'description' => HOME_META_DESCRIPTION],
            'gioi-thieu' => ['label' => 'Giới thiệu', 'path' => '/gioi-thieu', 'section' => 'about_schema', 'imageSection' => 'about_us'],
            'san-pham' => ['label' => 'Danh sách sản phẩm', 'path' => '/san-pham', 'section' => 'products_schema'],
        ];
    }

    private static function schemaPageFields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Tiêu đề trang', 'type' => 'text'],
            ['name' => 'meta.webpage.description', 'label' => 'Mô tả trang', 'type' => 'textarea'],
            ['name' => 'meta.inLanguage', 'label' => 'Ngôn ngữ (ví dụ vi-VN)', 'type' => 'text'],
            ['name' => 'meta.webpage.datePublished', 'label' => 'Ngày xuất bản (YYYY-MM-DD)', 'type' => 'text'],
            ['name' => 'meta.webpage.dateModified', 'label' => 'Ngày cập nhật (YYYY-MM-DD)', 'type' => 'text'],
            ['name' => 'meta.webpage.primaryImageUrl', 'label' => 'URL ảnh chính của trang', 'type' => 'text'],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        return [
            self::HOME_SCHEMA_KEY => [
                'label' => 'Thông tin schema trang chủ',
                'previewUrl' => '/',
                'description' => 'Các trường để trống dùng dữ liệu website hiện có. URL và @id lấy từ địa chỉ website.',
                'fields' => [
                    ...self::schemaPageFields(),
                    ['name' => 'meta.website.name', 'label' => 'Tên website', 'type' => 'text'],
                    ['name' => 'meta.website.alternateName', 'label' => 'Tên website viết tắt', 'type' => 'text'],
                    ['name' => 'meta.organization.name', 'label' => 'Tên công ty', 'type' => 'text'],
                    ['name' => 'meta.organization.logoUrl', 'label' => 'URL logo công ty', 'type' => 'text'],
                    ['name' => 'meta.organization.email', 'label' => 'Email công ty', 'type' => 'text'],
                    ['name' => 'meta.organization.telephone', 'label' => 'Điện thoại công ty', 'type' => 'text'],
                    [
                        'name' => 'meta.organization.sameAs',
                        'label' => 'Hồ sơ mạng xã hội',
                        'type' => 'list',
                        'itemFields' => [['key' => 'url', 'label' => 'URL hồ sơ', 'type' => 'text']],
                    ],
                ],
            ],
            'about_schema' => [
                'label' => 'Thông tin schema trang giới thiệu',
                'previewUrl' => '/gioi-thieu',
                'description' => 'Các trường để trống dùng dữ liệu SEO và nội dung hiện có của trang.',
                'fields' => self::schemaPageFields(),
            ],
            'products_schema' => [
                'label' => 'Thông tin schema trang danh sách sản phẩm',
                'previewUrl' => '/san-pham',
                'description' => 'Các trường để trống dùng dữ liệu SEO của trang.',
                'fields' => self::schemaPageFields(),
            ],
            'hero_banner' => [
                'label' => 'Banner trang chủ',
                'previewUrl' => '/',
                'fields' => [
                    ['name' => 'title', 'label' => 'Tiêu đề banner', 'type' => 'text', 'required' => true],
                    ['name' => 'subtitle', 'label' => 'Mô tả ngắn (tùy chọn)', 'type' => 'textarea'],
                    ['name' => 'image', 'label' => 'Ảnh banner chính', 'type' => 'image', 'required' => true],
                    ['name' => 'meta.buttonText', 'label' => 'Nội dung nút bấm (tùy chọn)', 'type' => 'text'],
                    ['name' => 'meta.buttonUrl', 'label' => 'Đường dẫn nút bấm (tùy chọn)', 'type' => 'text'],
                ],
            ],
            'about_us' => [
                'label' => 'Giới thiệu DKD Bio Barrier',
                'previewUrl' => '/gioi-thieu',
                'fields' => [
                    ['name' => 'title', 'label' => 'Tiêu đề', 'type' => 'text'],
                    ['name' => 'subtitle', 'label' => 'Tiêu đề phụ', 'type' => 'text'],
                    ['name' => 'paragraphs', 'label' => 'Nội dung giới thiệu', 'type' => 'richtext', 'required' => true],
                    ['name' => 'image', 'label' => 'Hình ảnh giới thiệu', 'type' => 'image'],
                ],
            ],
            'patents' => [
                'label' => 'Bằng sáng chế',
                'previewUrl' => '/',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => 'Danh sách bằng sáng chế',
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => 'Tên / Mô tả bằng sáng chế', 'type' => 'text', 'required' => true],
                            ['key' => 'image', 'label' => 'Ảnh bằng sáng chế', 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'navigation_menu' => [
                'label' => 'Menu Header',
                'previewUrl' => '/',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => 'Danh sách mục menu',
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'name', 'label' => 'Tên menu', 'type' => 'text', 'required' => true],
                            ['key' => 'url', 'label' => 'Đường dẫn (VD: /gioi-thieu)', 'type' => 'text', 'required' => true],
                            ['key' => 'isParent', 'label' => 'Có menu con (dropdown)', 'type' => 'boolean'],
                            ['key' => 'visible', 'label' => 'Hiển thị', 'type' => 'boolean'],
                        ],
                    ],
                ],
            ],
            'company_information' => [
                'label' => 'Thông tin công ty & Footer',
                'previewUrl' => '/',
                'fields' => [
                    ['name' => 'title', 'label' => 'Tên công ty', 'type' => 'text', 'required' => true],
                    ['name' => 'meta.alternateName', 'label' => 'Tên thương hiệu viết tắt', 'type' => 'text'],
                    ['name' => 'subtitle', 'label' => 'Tiêu đề khối liên hệ', 'type' => 'text'],
                    ['name' => 'image', 'label' => 'Logo công ty', 'type' => 'image'],
                    ['name' => 'meta.address.text', 'label' => 'Địa chỉ', 'type' => 'text'],
                    ['name' => 'meta.hotline.text', 'label' => 'Hotline hiển thị', 'type' => 'text'],
                    ['name' => 'meta.hotline.url', 'label' => 'Link gọi (tel:...)', 'type' => 'text'],
                    ['name' => 'meta.email.text', 'label' => 'Email hiển thị', 'type' => 'text'],
                    ['name' => 'meta.email.url', 'label' => 'Link gửi mail (mailto:...)', 'type' => 'text'],
                    ['name' => 'meta.mapEmbedUrl', 'label' => 'Link nhúng Google Maps', 'type' => 'text'],
                    ['name' => 'meta.copyright', 'label' => 'Dòng bản quyền (Copyright)', 'type' => 'text'],
                    [
                        'name' => 'meta.socials',
                        'label' => 'Mạng xã hội',
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => 'Tên mạng xã hội', 'type' => 'text', 'required' => true],
                            ['key' => 'url', 'label' => 'Đường dẫn', 'type' => 'text', 'required' => true],
                            ['key' => 'icon', 'label' => 'Icon', 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'newsletter_register' => [
                'label' => 'Banner Đăng ký nhận tin',
                'previewUrl' => '/',
                'fields' => [
                    ['name' => 'image', 'label' => 'Ảnh bên trái form đăng ký', 'type' => 'image'],
                    ['name' => 'meta.imageUrl', 'label' => 'Đường dẫn khi nhấn vào ảnh', 'type' => 'text'],
                ],
            ],
            'skin_care_values' => [
                'label' => 'Nâng niu làn da của bạn',
                'previewUrl' => '/',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => 'Danh sách giá trị (4 mục)',
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => 'Tiêu đề', 'type' => 'textarea', 'required' => true],
                            ['key' => 'icon', 'label' => 'Biểu tượng (Icon)', 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'company_journey' => [
                'label' => 'Câu chuyện hành trình DKD',
                'previewUrl' => '/gioi-thieu',
                'fields' => [
                    [
                        'name' => 'meta.milestones',
                        'label' => 'Các mốc năm hành trình',
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'year', 'label' => 'Năm', 'type' => 'text', 'required' => true],
                            ['key' => 'title', 'label' => 'Tiêu đề mốc', 'type' => 'text', 'required' => true],
                            ['key' => 'paragraphs', 'label' => 'Nội dung', 'type' => 'richtext'],
                            ['key' => 'image', 'label' => 'Ảnh minh họa', 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'vision_mission' => [
                'label' => 'Tầm nhìn & Sứ mệnh',
                'previewUrl' => '/gioi-thieu',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => 'Danh sách Tầm nhìn / Sứ mệnh',
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => 'Tiêu đề', 'type' => 'text', 'required' => true],
                            ['key' => 'paragraphs', 'label' => 'Nội dung', 'type' => 'richtext'],
                            ['key' => 'icon', 'label' => 'Icon', 'type' => 'image'],
                            ['key' => 'image', 'label' => 'Hình ảnh', 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'core_values' => [
                'label' => 'Giá trị cốt lõi',
                'previewUrl' => '/gioi-thieu',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => 'Danh sách giá trị cốt lõi',
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => 'Tiêu đề', 'type' => 'text', 'required' => true],
                            ['key' => 'description', 'label' => 'Mô tả', 'type' => 'textarea'],
                            ['key' => 'icon', 'label' => 'Icon', 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'superior_formulas' => [
                'label' => 'Công thức vượt trội',
                'previewUrl' => '/gioi-thieu',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => 'Danh sách công thức',
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => 'Tiêu đề', 'type' => 'text', 'required' => true],
                            ['key' => 'description', 'label' => 'Mô tả', 'type' => 'textarea'],
                            ['key' => 'icon', 'label' => 'Icon', 'type' => 'image'],
                        ],
                    ],
                ],
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }
}
