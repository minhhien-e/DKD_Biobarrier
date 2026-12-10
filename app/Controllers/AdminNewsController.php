<?php

class AdminNewsController extends AdminBaseController
{
    private AdminNewsRepositoryInterface $newsRepository;
    private ImageUploader $uploadService;

    public function __construct(
        AdminNewsRepositoryInterface $newsRepository,
        ImageUploader $uploadService,
        private SeoSchemaService $seoSchemaService,
        private SeoMetaServiceInterface $seoMetaService
    ) {
        parent::__construct();
        $this->newsRepository = $newsRepository;
        $this->uploadService = $uploadService;
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $this->renderAdmin('admin/news/index.php', [
            'pageTitle' => 'Quản lý Tin tức - ' . APP_NAME,
            'pageHeading' => 'Quản lý Tin tức / Blog',
            'activeMenu' => 'news',
            'newsList' => $search === '' ? $this->newsRepository->findAll() : $this->newsRepository->search($search),
            'searchTerm' => $search,
            'searchLabel' => 'Tiêu đề bài viết',
        ]);
    }

    public function create(): void
    {
        $this->renderAdmin('admin/news/form.php', [
            'pageTitle' => 'Thêm Tin tức - ' . APP_NAME,
            'pageHeading' => 'Thêm bài viết mới',
            'activeMenu' => 'news',
            'news' => null,
        ]);
    }

    public function store(): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['title' => 'Tiêu đề', 'content' => 'Nội dung']);

        $title = trim((string) ($_POST['title'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? '')) ?: $this->slugify($title);
        $image = $this->uploadService->upload($_FILES['image_file'] ?? null) ?: trim((string) ($_POST['image'] ?? ''));

        $newId = $this->newsRepository->create([
            'title' => $title,
            'slug' => $slug,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'content' => trim((string) ($_POST['content'] ?? '')),
            'image' => $image,
            'published_at' => trim((string) ($_POST['published_at'] ?? '')),
            'location' => trim((string) ($_POST['location'] ?? '')),
        ]);

        $created = $this->newsRepository->findById($newId);
        if ($created !== null) {
            $this->seoMetaService->generateDefaultsForEntity(SeoSchemaType::News, $created);
        }

        $this->flash('success', 'Đã thêm bài viết mới.');
        $this->redirect('/admin/news');
    }

    public function edit(string $id): void
    {
        $news = $this->newsRepository->findById((int) $id);
        if ($news === null) {
            $this->flash('error', 'Không tìm thấy bài viết.');
            $this->redirect('/admin/news');
        }

        $this->renderAdmin('admin/news/form.php', [
            'pageTitle' => 'Sửa Tin tức - ' . APP_NAME,
            'pageHeading' => 'Chỉnh sửa bài viết',
            'activeMenu' => 'news',
            'news' => $news,
            'schemaEntry' => $this->seoSchemaService->findForTarget(SeoSchemaType::News, (string) $news->id),
            'metadataEntry' => $this->seoMetaService->findForTarget(SeoSchemaType::News, (string) $news->id, $news->slug),
            'jsonLdDefaults' => $this->seoSchemaService->build(SeoSchemaType::News, $news),
        ]);
    }

    public function update(string $id): void
    {
        $this->verifyCsrf();
        InputValidator::required($_POST, ['title' => 'Tiêu đề', 'content' => 'Nội dung']);

        $title = trim((string) ($_POST['title'] ?? ''));
        $slug = trim((string) ($_POST['slug'] ?? '')) ?: $this->slugify($title);
        $uploaded = $this->uploadService->upload($_FILES['image_file'] ?? null);
        $image = $uploaded ?: trim((string) ($_POST['image'] ?? ''));

        $this->newsRepository->update((int) $id, [
            'title' => $title,
            'slug' => $slug,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'content' => trim((string) ($_POST['content'] ?? '')),
            'image' => $image,
            'published_at' => trim((string) ($_POST['published_at'] ?? '')),
            'location' => trim((string) ($_POST['location'] ?? '')),
        ]);

        $this->flash('success', 'Đã cập nhật bài viết.');
        $this->redirect('/admin/news');
    }

    public function delete(string $id): void
    {
        $this->verifyCsrf();
        $newsId = (int) $id;
        $this->newsRepository->delete($newsId);
        $this->flash('success', 'Đã xóa bài viết.');
        $this->redirect('/admin/news');
    }
}
