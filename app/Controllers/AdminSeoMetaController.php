<?php

class AdminSeoMetaController extends AdminBaseController
{
    public function __construct(
        private SeoMetaServiceInterface $service,
        private AdminSeoEditor $editor
    ) {
        parent::__construct();
    }

    public function updatePage(string $pageKey): void
    {
        $this->verifyCsrf();
        if (!isset(ContentSchema::schemaPages()[$pageKey])) {
            $this->flash('error', 'Không tìm thấy trang.');
            $this->redirect('/admin/schema-page');
        }

        $this->save(SeoSchemaType::Page, $pageKey, '/admin/schema-page/' . $pageKey);
    }

    public function updateEntity(string $type, string $id): void
    {
        $this->verifyCsrf();
        $schemaType = SeoSchemaType::tryFrom($type);
        $id = (int) $id;
        [$entity, $section] = $this->editor->resolveEntity($schemaType, $id);
        if ($entity === null) {
            $this->flash('error', 'Không tìm thấy đối tượng cần lưu metadata.');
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
            $this->flash($saved ? 'success' : 'error', $saved ? 'Đã lưu metadata.' : 'Không lưu được metadata.');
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
