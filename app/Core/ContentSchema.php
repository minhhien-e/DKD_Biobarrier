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
            HOME_PAGE_KEY => ['label' => Translator::translate('breadcrumb.home'), 'path' => '/', 'section' => self::HOME_SCHEMA_KEY, 'imageSection' => 'hero_banner', 'description' => Translator::translate('seo.home_description', ['brand' => APP_NAME])],
            'gioi-thieu' => ['label' => Translator::translate('about.title'), 'path' => '/gioi-thieu', 'breadcrumbLabel' => 'about', 'section' => 'about_schema', 'imageSection' => 'about_us'],
            'san-pham' => ['label' => Translator::translate('content_editor.products'), 'path' => '/san-pham', 'breadcrumbLabel' => 'products', 'section' => 'products_schema'],
        ];
    }

    public static function pageTargetKey(string $pageKey, string $language = RequestLanguage::DEFAULT): string
    {
        return $language === RequestLanguage::DEFAULT ? $pageKey : $pageKey . ':' . $language;
    }

    /** @return array{0: string, 1: string} [pageKey, languageCode] */
    public static function parsePageTargetKey(string $targetKey): array
    {
        if (str_contains($targetKey, ':')) {
            [$pageKey, $language] = explode(':', $targetKey, 2);
            if ($pageKey !== '' && $language !== '') {
                return [$pageKey, $language];
            }
        }

        return [$targetKey, RequestLanguage::DEFAULT];
    }

    private static function schemaPageFields(): array
    {
        return [
            ['name' => 'title', 'label' => Translator::translate('content_editor.page_title'), 'type' => 'text'],
            ['name' => 'meta.webpage.description', 'label' => Translator::translate('content_editor.page_description'), 'type' => 'textarea'],
            ['name' => 'meta.webpage.datePublished', 'label' => Translator::translate('content_editor.date_published'), 'type' => 'text'],
            ['name' => 'meta.webpage.dateModified', 'label' => Translator::translate('content_editor.date_modified'), 'type' => 'text'],
            ['name' => 'meta.webpage.primaryImageUrl', 'label' => Translator::translate('content_editor.primary_image'), 'type' => 'text'],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        return [
            self::HOME_SCHEMA_KEY => [
                'pageKey' => HOME_PAGE_KEY,
                'label' => Translator::translate('content_editor.home_schema'),
                'previewUrl' => '/',
                'description' => Translator::translate('content_editor.home_schema_help'),
                'fields' => [
                    ...self::schemaPageFields(),
                    ['name' => 'meta.website.name', 'label' => Translator::translate('content_editor.website_name'), 'type' => 'text'],
                    ['name' => 'meta.website.alternateName', 'label' => Translator::translate('content_editor.website_short_name'), 'type' => 'text'],
                    ['name' => 'meta.organization.name', 'label' => Translator::translate('content_editor.company_name'), 'type' => 'text'],
                    ['name' => 'meta.organization.logoUrl', 'label' => Translator::translate('content_editor.logo_url'), 'type' => 'text'],
                    ['name' => 'meta.organization.email', 'label' => Translator::translate('content_editor.company_email'), 'type' => 'text'],
                    ['name' => 'meta.organization.telephone', 'label' => Translator::translate('content_editor.company_phone'), 'type' => 'text'],
                    [
                        'name' => 'meta.organization.sameAs',
                        'label' => Translator::translate('content_editor.social_profiles'),
                        'type' => 'list',
                        'itemFields' => [['key' => 'url', 'label' => Translator::translate('content_editor.profile_url'), 'type' => 'text']],
                    ],
                ],
            ],
            'about_schema' => [
                'pageKey' => 'gioi-thieu',
                'label' => Translator::translate('content_editor.about_schema'),
                'previewUrl' => '/gioi-thieu',
                'description' => Translator::translate('content_editor.about_schema_help'),
                'fields' => self::schemaPageFields(),
            ],
            'products_schema' => [
                'pageKey' => 'san-pham',
                'label' => Translator::translate('content_editor.products_schema'),
                'previewUrl' => '/san-pham',
                'description' => Translator::translate('content_editor.products_schema_help'),
                'fields' => self::schemaPageFields(),
            ],
            'hero_banner' => [
                'pageKey' => HOME_PAGE_KEY,
                'label' => Translator::translate('content_editor.hero_banner'),
                'previewUrl' => '/',
                'fields' => [
                    ['name' => 'title', 'label' => Translator::translate('content_editor.banner_title'), 'type' => 'text', 'required' => true],
                    ['name' => 'subtitle', 'label' => Translator::translate('content_editor.optional_summary'), 'type' => 'textarea'],
                    ['name' => 'image', 'label' => Translator::translate('content_editor.banner_image'), 'type' => 'image', 'required' => true],
                    ['name' => 'meta.buttonText', 'label' => Translator::translate('content_editor.button_text'), 'type' => 'text'],
                    ['name' => 'meta.buttonUrl', 'label' => Translator::translate('content_editor.button_url'), 'type' => 'text'],
                ],
            ],
            'about_us' => [
                'pageKey' => 'gioi-thieu',
                'label' => Translator::translate('content_editor.about_section'),
                'previewUrl' => '/gioi-thieu',
                'fields' => [
                    ['name' => 'title', 'label' => Translator::translate('admin.title'), 'type' => 'text'],
                    ['name' => 'subtitle', 'label' => Translator::translate('content_editor.subtitle'), 'type' => 'text'],
                    ['name' => 'paragraphs', 'label' => Translator::translate('content_editor.about_content'), 'type' => 'richtext', 'required' => true],
                    ['name' => 'image', 'label' => Translator::translate('content_editor.about_image'), 'type' => 'image'],
                ],
            ],
            'patents' => [
                'pageKey' => HOME_PAGE_KEY,
                'label' => Translator::translate('home.patents'),
                'previewUrl' => '/',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => Translator::translate('content_editor.patent_list'),
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => Translator::translate('content_editor.patent_title'), 'type' => 'text', 'required' => true],
                            ['key' => 'image', 'label' => Translator::translate('content_editor.patent_image'), 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'navigation_menu' => [
                'pageKey' => HOME_PAGE_KEY,
                'label' => Translator::translate('content_editor.menu'),
                'previewUrl' => '/',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => Translator::translate('content_editor.menu_items'),
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'name', 'label' => Translator::translate('content_editor.menu_name'), 'type' => 'text', 'required' => true],
                            ['key' => 'url', 'label' => Translator::translate('content_editor.menu_url'), 'type' => 'text', 'required' => true],
                            ['key' => 'isParent', 'label' => Translator::translate('content_editor.dropdown'), 'type' => 'boolean'],
                            ['key' => 'visible', 'label' => Translator::translate('content_editor.visible'), 'type' => 'boolean'],
                        ],
                    ],
                ],
            ],
            'company_information' => [
                'pageKey' => HOME_PAGE_KEY,
                'label' => Translator::translate('content_editor.company_footer'),
                'previewUrl' => '/',
                'fields' => [
                    ['name' => 'title', 'label' => Translator::translate('content_editor.company_name'), 'type' => 'text', 'required' => true],
                    ['name' => 'meta.alternateName', 'label' => Translator::translate('content_editor.brand_short_name'), 'type' => 'text'],
                    ['name' => 'subtitle', 'label' => Translator::translate('content_editor.contact_heading'), 'type' => 'text'],
                    ['name' => 'image', 'label' => Translator::translate('content_editor.company_logo'), 'type' => 'image'],
                    ['name' => 'meta.address.text', 'label' => Translator::translate('content_editor.address'), 'type' => 'text'],
                    ['name' => 'meta.hotline.text', 'label' => Translator::translate('content_editor.hotline'), 'type' => 'text'],
                    ['name' => 'meta.hotline.url', 'label' => Translator::translate('content_editor.phone_url'), 'type' => 'text'],
                    ['name' => 'meta.email.text', 'label' => Translator::translate('content_editor.email_display'), 'type' => 'text'],
                    ['name' => 'meta.email.url', 'label' => Translator::translate('content_editor.email_url'), 'type' => 'text'],
                    ['name' => 'meta.mapEmbedUrl', 'label' => Translator::translate('content_editor.maps_url'), 'type' => 'text'],
                    ['name' => 'meta.copyright', 'label' => Translator::translate('content_editor.copyright'), 'type' => 'text'],
                    [
                        'name' => 'meta.socials',
                        'label' => Translator::translate('content_editor.social'),
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => Translator::translate('content_editor.social_name'), 'type' => 'text', 'required' => true],
                            ['key' => 'url', 'label' => Translator::translate('content_editor.link'), 'type' => 'text', 'required' => true],
                            ['key' => 'icon', 'label' => Translator::translate('content_editor.icon'), 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'newsletter_register' => [
                'pageKey' => HOME_PAGE_KEY,
                'label' => Translator::translate('content_editor.newsletter_banner'),
                'previewUrl' => '/',
                'fields' => [
                    ['name' => 'title', 'label' => 'Tiêu đề form (để trống dùng mặc định)', 'type' => 'text'],
                    ['name' => 'meta.submitText', 'label' => 'Chữ nút gửi (để trống dùng mặc định)', 'type' => 'text'],
                    ['name' => 'meta.formType', 'label' => 'Mã mục đích / chiến dịch (VD: newsletter, workshop-lipid)', 'type' => 'text'],
                    ['name' => 'image', 'label' => Translator::translate('content_editor.newsletter_image'), 'type' => 'image'],
                    ['name' => 'meta.imageUrl', 'label' => Translator::translate('content_editor.newsletter_image_url'), 'type' => 'text'],
                ],
            ],
            'skin_care_values' => [
                'pageKey' => HOME_PAGE_KEY,
                'label' => Translator::translate('home.skin_care'),
                'previewUrl' => '/',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => Translator::translate('content_editor.skin_values'),
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => Translator::translate('admin.title'), 'type' => 'textarea', 'required' => true],
                            ['key' => 'icon', 'label' => Translator::translate('content_editor.icon_label'), 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'company_journey' => [
                'pageKey' => 'gioi-thieu',
                'label' => Translator::translate('content_editor.journey'),
                'previewUrl' => '/gioi-thieu',
                'fields' => [
                    [
                        'name' => 'meta.milestones',
                        'label' => Translator::translate('content_editor.milestones'),
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'year', 'label' => Translator::translate('content_editor.year'), 'type' => 'text', 'required' => true],
                            ['key' => 'title', 'label' => Translator::translate('content_editor.milestone_title'), 'type' => 'text', 'required' => true],
                            ['key' => 'paragraphs', 'label' => Translator::translate('admin.body'), 'type' => 'richtext'],
                            ['key' => 'image', 'label' => Translator::translate('content_editor.illustration'), 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'vision_mission' => [
                'pageKey' => 'gioi-thieu',
                'label' => Translator::translate('content_editor.vision'),
                'previewUrl' => '/gioi-thieu',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => Translator::translate('content_editor.vision_list'),
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => Translator::translate('admin.title'), 'type' => 'text', 'required' => true],
                            ['key' => 'paragraphs', 'label' => Translator::translate('admin.body'), 'type' => 'richtext'],
                            ['key' => 'icon', 'label' => Translator::translate('content_editor.icon'), 'type' => 'image'],
                            ['key' => 'image', 'label' => Translator::translate('content_editor.image'), 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'core_values' => [
                'pageKey' => 'gioi-thieu',
                'label' => Translator::translate('about.core_values'),
                'previewUrl' => '/gioi-thieu',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => Translator::translate('content_editor.core_list'),
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => Translator::translate('admin.title'), 'type' => 'text', 'required' => true],
                            ['key' => 'description', 'label' => Translator::translate('common.description'), 'type' => 'textarea'],
                            ['key' => 'icon', 'label' => Translator::translate('content_editor.icon'), 'type' => 'image'],
                        ],
                    ],
                ],
            ],
            'superior_formulas' => [
                'pageKey' => 'gioi-thieu',
                'label' => Translator::translate('about.formulas'),
                'previewUrl' => '/gioi-thieu',
                'fields' => [
                    [
                        'name' => 'meta.items',
                        'label' => Translator::translate('content_editor.formula_list'),
                        'type' => 'list',
                        'itemFields' => [
                            ['key' => 'title', 'label' => Translator::translate('admin.title'), 'type' => 'text', 'required' => true],
                            ['key' => 'description', 'label' => Translator::translate('common.description'), 'type' => 'textarea'],
                            ['key' => 'icon', 'label' => Translator::translate('content_editor.icon'), 'type' => 'image'],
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
