<?php

class AdminContentController extends AdminBaseController
{
    private AdminContentRepositoryInterface $contentRepository;
    private ContentFormMapper $formMapper;

    public function __construct(
        AdminContentRepositoryInterface $contentRepository,
        ContentFormMapper $formMapper,
        private ImageUploader $uploads
    ) {
        parent::__construct();
        $this->contentRepository = $contentRepository;
        $this->formMapper = $formMapper;
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $schemas = ContentSchema::all();
        $this->renderAdmin('admin/contents/index.php', [
            'pageTitle' => 'Quản lý Nội dung tĩnh - ' . APP_NAME,
            'pageHeading' => 'Quản lý Nội dung tĩnh',
            'activeMenu' => 'contents',
            'sections' => $this->contentRepository->findAllRaw($search, array_map(static fn(array $schema): string => $schema['label'], $schemas)),
            'schemas' => $schemas,
            'searchTerm' => $search,
            'searchLabel' => 'Tên hoặc tiêu đề mục nội dung',
        ]);
    }

    public function toggleVisibility(string $key): void
    {
        $this->verifyCsrf();
        $this->contentRepository->toggleVisibility($key);
        $this->flash('success', 'Đã cập nhật trạng thái hiển thị.');
        $this->redirect('/admin/contents');
    }

    public function edit(string $key): void
    {
        $row = $this->contentRepository->findRawByKey($key);
        $schema = ContentSchema::get($key);

        if ($schema === null) {
            $this->flash('error', 'Không tìm thấy mục nội dung cần chỉnh sửa.');
            $this->redirect('/admin/contents');
        }

        $data = [
            'key' => $key,
            'title' => (string) ($row['title'] ?? ''),
            'subtitle' => (string) ($row['subtitle'] ?? ''),
            'paragraphs' => json_decode((string) ($row['paragraphs'] ?? '[]'), true) ?: [],
            'image' => (string) ($row['image'] ?? ''),
            'meta' => json_decode((string) ($row['meta'] ?? '{}'), true) ?: [],
            'is_visible' => (int) ($row['is_visible'] ?? 1),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        ];

        $this->renderAdmin('admin/contents/form.php', [
            'pageTitle' => 'Chỉnh sửa: ' . $schema['label'] . ' - ' . APP_NAME,
            'pageHeading' => 'Chỉnh sửa: ' . $schema['label'],
            'activeMenu' => 'contents',
            'sectionData' => $data,
            'schema' => $schema,
        ]);
    }

    public function update(string $key): void
    {
        $this->verifyCsrf();

        $existing = $this->contentRepository->findRawByKey($key) ?? [];
        $schema = ContentSchema::get($key);
        if ($schema === null) {
            $this->flash('error', 'Không tìm thấy mục nội dung.');
            $this->redirect('/admin/contents');
        }

        try {
            $this->uploads->withRollback(function () use ($key, $schema, $existing): void {
                $payload = $this->formMapper->buildPayload($schema, $existing, $_POST, $_FILES);
                if (!$this->contentRepository->upsert($key, $payload)) {
                    throw new RuntimeException('Không thể lưu nội dung.');
                }
            });
            $this->flash('success', 'Đã lưu thay đổi thành công!');
        } catch (AppException $e) {
            $this->flash('error', 'Lưu thất bại: ' . $e->getMessage());
        }

        // Giữ nguyên ở trang chỉnh sửa để người dùng thấy ngay dữ liệu vừa cập nhật
        $this->redirect('/admin/contents/edit/' . $key);
    }
}
