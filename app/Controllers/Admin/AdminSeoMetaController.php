<?php

class AdminSeoMetaController extends AdminBaseController
{
    public function __construct(
        private SeoMetaServiceInterface $service,
        private AdminSeoEditor $editor,
        private LanguageService $languages
    ) {
        parent::__construct();
    }

    public function updatePage(string $pageKey): void
    {
        $this->verifyCsrf();
        if (!isset(ContentSchema::schemaPages()[$pageKey])) {
            $this->flash('error', Translator::translate('admin_pages.page_missing'));
            $this->redirect('/admin/schema-page');
        }

        $rawLang = $_POST['lang'] ?? ($_GET['lang'] ?? null);
        $language = is_string($rawLang) && $rawLang !== ''
            ? ($this->languages->find($rawLang)?->code ?? RequestLanguage::DEFAULT)
            : RequestLanguage::DEFAULT;
        $targetKey = ContentSchema::pageTargetKey($pageKey, $language);
        $editUrl = '/admin/schema-page/' . $pageKey . ($language === RequestLanguage::DEFAULT ? '' : '?lang=' . rawurlencode($language));

        $this->save(SeoSchemaType::Page, $targetKey, $editUrl);
    }

    public function updateEntity(string $type, string $id): void
    {
        $this->verifyCsrf();
        $schemaType = SeoSchemaType::tryFrom($type);
        $id = (int) $id;
        [$entity, $section] = $this->editor->resolveEntity($schemaType, $id);
        if ($entity === null) {
            $this->flash('error', Translator::translate('admin_pages.meta_target_missing'));
            $this->redirect($section === null ? '/admin/schema-page' : '/admin/' . $section);
        }

        $this->save($schemaType, (string) $entity->id, '/admin/' . $section . '/edit/' . $entity->id);
    }

    private function save(SeoSchemaType $type, string $key, string $editUrl): void
    {
        try {
            $saved = $this->service->saveForTarget($type, $key, $_POST);
            if ($saved) {
                unset($_SESSION['_seo_metadata_draft']);
            }
            $this->flash($saved ? 'success' : 'error', $saved ? Translator::translate('admin_pages.meta_saved') : Translator::translate('admin_pages.meta_failed'));
        } catch (ValidationException $exception) {
            $values = [];
            foreach (['title', 'description', 'canonical_url', 'robots', 'og_title', 'og_description', 'og_image'] as $field) {
                $value = $_POST[$field] ?? '';
                $values[$field] = is_string($value) ? mb_substr($value, 0, 2000) : '';
            }
            $_SESSION['_seo_metadata_draft'] = [
                'type' => $type->value, 'key' => $key, 'values' => $values,
                'active' => ($_POST['is_active'] ?? null) === '1',
                'errors' => $exception->toProblemDetails()['errors'] ?? [],
            ];
            $this->flash('error', $exception->detail());
        }

        $this->redirect(SeoAdminQuery::editorPath($editUrl, SeoAdminQuery::context($_POST['seo_context'] ?? ''), 'seo-metadata'));
    }
}
