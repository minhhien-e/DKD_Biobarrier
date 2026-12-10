<?php

class AdminSeoSchemaController extends AdminBaseController
{
    public function __construct(
        private SeoSchemaService $service,
        private AdminSeoEditor $editor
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
            ...$this->editor->viewData(SeoSchemaType::Page, $pageKey),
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
        $this->redirect(SeoAdminQuery::editorPath('/admin/schema-page/' . $pageKey, SeoAdminQuery::context($_POST['seo_context'] ?? ''), 'entity-json-ld'));
    }

    public function updateEntity(string $type, string $id): void
    {
        $this->verifyCsrf();
        $schemaType = SeoSchemaType::tryFrom($type);
        $entityId = (int) $id;
        [$entity, $section] = $this->editor->resolveEntity($schemaType, $entityId);

        if ($entity === null || $section === null) {
            $this->flash('error', 'Không tìm thấy đối tượng để lưu JSON-LD.');
            $this->redirect($section === null ? '/admin/schema-page' : '/admin/' . $section);
        }

        $this->saveSchema($schemaType, (string) $entity->id);
        $anchor = $schemaType === SeoSchemaType::Product ? 'product-json-ld' : 'entity-json-ld';
        $this->redirect(SeoAdminQuery::editorPath('/admin/' . $section . '/edit/' . $entity->id, SeoAdminQuery::context($_POST['seo_context'] ?? ''), $anchor));
    }

    public function updateProduct(string $id): void
    {
        $this->updateEntity(SeoSchemaType::Product->value, $id);
    }

    private function saveSchema(SeoSchemaType $type, string $key): void
    {
        if (($_POST['schema_mode'] ?? '') === 'auto') {
            $saved = $this->service->useGeneratedForTarget($type, $key);
            if ($saved) {
                unset($_SESSION['_seo_schema_draft']);
            }
            $this->flash($saved ? 'success' : 'error', $saved ? 'Đã chuyển sang schema tự sinh.' : 'Không thể đổi sang schema tự sinh.');
            return;
        }

        $jsonLd = $_POST['json_ld'] ?? '';
        $saved = is_string($jsonLd) && $this->service->saveForTarget($type, $key, trim($jsonLd));
        if ($saved) {
            unset($_SESSION['_seo_schema_draft']);
        } elseif (is_string($jsonLd) && strlen($jsonLd) <= 65536) {
            $_SESSION['_seo_schema_draft'] = ['type' => $type->value, 'key' => $key, 'value' => $jsonLd];
        }
        $this->flash(
            $saved ? 'success' : 'error',
            $saved ? 'Đã lưu JSON-LD.' : 'Không lưu được. Hãy nhập JSON-LD hợp lệ.'
        );
    }
}
