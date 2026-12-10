<?php

class AdminSeoSchemaController extends AdminBaseController
{
    public function __construct(
        private SeoSchemaService $service,
        private CategoryRepositoryInterface $categoryRepository,
        private NewsRepositoryInterface $newsRepository,
        private SeoMetaServiceInterface $seoMetaService
    ) {
        parent::__construct();
    }

    public function index(string $pageKey = HOME_PAGE_KEY): void
    {
        $pages = ContentSchema::schemaPages();
        $page = $pages[$pageKey] ?? null;
        if ($page === null) {
            $this->redirect('/admin/schema-page');
        }

        $this->renderAdmin('admin/schema-page/page.php', [
            'pageTitle' => 'Schema Page - ' . APP_NAME,
            'pageHeading' => 'Schema Page · ' . $page['label'],
            'activeMenu' => 'schema-page',
            'schemaPages' => $pages,
            'schemaPageKey' => $pageKey,
            'schemaContentKey' => $page['section'],
            'schemaEntry' => $this->service->findForTarget(SeoSchemaType::Page, $pageKey),
            'metadataEntry' => $this->seoMetaService->findForTarget(SeoSchemaType::Page, $pageKey),
            'jsonLdDefaults' => $this->service->build(SeoSchemaType::Page, targetKey: $pageKey),
        ]);
    }

    public function updatePage(string $pageKey): void
    {
        $this->verifyCsrf();
        if (!isset(ContentSchema::schemaPages()[$pageKey])) {
            $this->flash('error', 'Không tìm thấy trang cần lưu JSON-LD.');
            $this->redirect('/admin/schema-page');
        }

        $this->saveSchema(SeoSchemaType::Page, $pageKey);
        $this->redirect('/admin/schema-page/' . $pageKey);
    }

    public function updateEntity(string $type, string $id): void
    {
        $this->verifyCsrf();
        $schemaType = SeoSchemaType::tryFrom($type);
        $entityId = (int) $id;
        [$entity, $section] = match ($schemaType) {
            SeoSchemaType::Category => [$this->categoryRepository->findById($entityId), 'categories'],
            SeoSchemaType::News => [$this->newsRepository->findById($entityId), 'news'],
            default => [null, null],
        };

        if ($entity === null || $section === null) {
            $this->flash('error', 'Không tìm thấy đối tượng để lưu JSON-LD.');
            $this->redirect($section === null ? '/admin/schema-page' : '/admin/' . $section);
        }

        $this->saveSchema($schemaType, (string) $entity->id);
        $this->redirect('/admin/' . $section . '/edit/' . $entity->id . '#entity-json-ld');
    }

    private function saveSchema(SeoSchemaType $type, string $key): void
    {
        $jsonLd = $_POST['json_ld'] ?? '';
        $saved = is_string($jsonLd) && $this->service->saveForTarget($type, $key, trim($jsonLd));
        $this->flash(
            $saved ? 'success' : 'error',
            $saved ? 'Đã lưu JSON-LD.' : 'Không lưu được. Hãy nhập JSON-LD hợp lệ.'
        );
    }
}
