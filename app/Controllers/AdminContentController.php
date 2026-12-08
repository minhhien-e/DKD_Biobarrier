<?php

class AdminContentController extends AdminBaseController
{
    private const LABELS = [
        'company_information' => 'Thông tin công ty & Footer',
        'navigation_menu' => 'Menu chính (Header)',
        'hero_banner' => 'Banner trang chủ',
        'about_us' => 'Giới thiệu (Về DKD Bio Barrier)',
        'skin_care_values' => 'Nâng niu làn da của bạn',
        'newsletter_register' => 'Ảnh & link Đăng ký nhận tin',
        'patents' => 'Bằng sáng chế',
        'company_journey' => 'Hành trình DKD (Timeline)',
        'vision_mission' => 'Tầm nhìn & Sứ mệnh',
        'core_values' => 'Giá trị cốt lõi',
        'superior_formulas' => 'Công thức vượt trội',
    ];

    private ContentRepository $contentRepository;
    private UploadService $uploadService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        ContentRepository $contentRepository,
        UploadService $uploadService
    ) {
        parent::__construct($layoutService);
        $this->contentRepository = $contentRepository;
        $this->uploadService = $uploadService;
    }

    public function index(): void
    {
        $this->renderAdmin('admin/contents/index.php', [
            'pageTitle' => 'Nội dung tĩnh - ' . APP_NAME,
            'pageHeading' => 'Quản lý Nội dung tĩnh toàn web',
            'activeMenu' => 'contents',
            'sections' => $this->contentRepository->findAllRaw(),
            'labels' => self::LABELS,
        ]);
    }

    public function edit(string $key): void
    {
        $section = $this->contentRepository->findRawByKey($key);
        if ($section === null) {
            $this->flash('error', 'Không tìm thấy mục nội dung.');
            $this->redirect('/admin/contents');
        }

        $this->renderAdmin('admin/contents/form.php', [
            'pageTitle' => 'Sửa nội dung - ' . APP_NAME,
            'pageHeading' => 'Chỉnh sửa: ' . (self::LABELS[$key] ?? $key),
            'activeMenu' => 'contents',
            'section' => $section,
        ]);
    }

    public function update(string $key): void
    {
        $this->verifyCsrf();

        $uploaded = $this->uploadService->upload($_FILES['image_file'] ?? null);
        $image = $uploaded ?: trim((string) ($_POST['image'] ?? ''));

        $paragraphLines = preg_split('/\r\n|\r|\n/', trim((string) ($_POST['paragraphs_text'] ?? '')));
        $paragraphs = array_values(array_filter(array_map('trim', $paragraphLines ?: [])));

        $button = json_decode((string) ($_POST['button_json'] ?? '[]'), true);
        if (!is_array($button)) {
            $this->flash('error', 'JSON của trường Button không hợp lệ.');
            $this->redirect('/admin/contents/edit/' . $key);
        }

        $meta = json_decode((string) ($_POST['meta_json'] ?? '{}'), true);
        if (!is_array($meta)) {
            $this->flash('error', 'JSON của trường Meta không hợp lệ.');
            $this->redirect('/admin/contents/edit/' . $key);
        }

        $this->contentRepository->upsert($key, [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'subtitle' => trim((string) ($_POST['subtitle'] ?? '')),
            'paragraphs' => $paragraphs,
            'quote' => trim((string) ($_POST['quote'] ?? '')),
            'image' => $image,
            'button' => $button,
            'meta' => $meta,
        ]);

        $this->flash('success', 'Đã lưu thay đổi nội dung.');
        $this->redirect('/admin/contents');
    }
}
