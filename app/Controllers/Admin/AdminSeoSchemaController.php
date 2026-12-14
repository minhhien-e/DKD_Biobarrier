<?php

class AdminSeoSchemaController extends AdminBaseController
{
    public function __construct(
        private SeoSchemaService $service,
        private AdminSeoEditor $editor,
        private LanguageService $languages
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

        $language = $this->resolveLanguage($_GET['lang'] ?? null);
        $targetKey = ContentSchema::pageTargetKey($pageKey, $language);

        $this->renderAdmin('admin/schema-page/page.php', [
            'pageTitle' => 'Schema Page - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.schema_page_heading', ['name' => $page['label']]) . ' (' . strtoupper($language) . ')',
            'activeMenu' => 'schema-page',
            'schemaPages' => $pages,
            'schemaPageKey' => $pageKey,
            'schemaLanguages' => $this->languages->all(),
            'schemaLanguage' => $language,
            'schemaContentKey' => $page['section'],
            ...$this->editor->viewData(SeoSchemaType::Page, $targetKey),
        ]);
    }

    public function updatePage(string $pageKey): void
    {
        $this->verifyCsrf();
        if (!isset(ContentSchema::schemaPages()[$pageKey])) {
            $this->flash('error', Translator::translate('admin_pages.schema_page_missing'));
            $this->redirect('/admin/schema-page');
        }

        $language = $this->resolveLanguage($_POST['lang'] ?? ($_GET['lang'] ?? null));
        $targetKey = ContentSchema::pageTargetKey($pageKey, $language);
        $this->saveSchema(SeoSchemaType::Page, $targetKey);

        $basePath = '/admin/schema-page/' . $pageKey . ($language === RequestLanguage::DEFAULT ? '' : '?lang=' . rawurlencode($language));
        $this->redirect(SeoAdminQuery::editorPath($basePath, SeoAdminQuery::context($_POST['seo_context'] ?? ''), 'entity-json-ld'));
    }

    private function resolveLanguage(mixed $raw): string
    {
        return is_string($raw) && $raw !== ''
            ? ($this->languages->find($raw)?->code ?? RequestLanguage::DEFAULT)
            : RequestLanguage::DEFAULT;
    }

    public function updateEntity(string $type, string $id): void
    {
        $this->verifyCsrf();
        $schemaType = SeoSchemaType::tryFrom($type);
        $entityId = (int) $id;
        [$entity, $section] = $this->editor->resolveEntity($schemaType, $entityId);

        if ($entity === null || $section === null) {
            $this->flash('error', Translator::translate('admin_pages.schema_target_missing'));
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
            $this->flash($saved ? 'success' : 'error', $saved ? Translator::translate('admin_pages.schema_automatic') : Translator::translate('admin_pages.schema_automatic_failed'));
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
            $saved ? Translator::translate('admin_pages.schema_saved') : Translator::translate('admin_pages.schema_save_failed')
        );
    }
}
