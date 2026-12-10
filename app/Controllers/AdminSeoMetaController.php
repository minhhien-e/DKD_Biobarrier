<?php

class AdminSeoMetaController extends AdminBaseController
{
    public function __construct(
        private SeoMetaServiceInterface $service,
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private NewsRepositoryInterface $news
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
        [$entity, $section] = match ($schemaType) {
            SeoSchemaType::Product => [$this->products->findById($id), 'products'],
            SeoSchemaType::Category => [$this->categories->findById($id), 'categories'],
            SeoSchemaType::News => [$this->news->findById($id), 'news'],
            default => [null, null],
        };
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
            $this->flash($saved ? 'success' : 'error', $saved ? 'Đã lưu metadata.' : 'Không lưu được metadata.');
        } catch (ValidationException $exception) {
            $this->flash('error', $exception->detail());
        }

        $this->redirect($editUrl . '#seo-metadata');
    }
}
