<?php

class AdminContentController extends AdminBaseController
{
    public function __construct(
        private AdminContentRepositoryInterface $contentRepository,
        private AdminContentService $contentService,
        private LanguageService $languages
    ) {
        parent::__construct();
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $language = $this->contentLanguage();
        $schemas = ContentSchema::all();
        $this->renderAdmin('admin/contents/index.php', [
            'pageTitle' => Translator::translate('admin_pages.content') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.content'),
            'activeMenu' => 'contents',
            'sections' => $this->contentRepository->findAllRaw($search, array_map(static fn(array $schema): string => $schema['label'], $schemas), $language),
            'schemas' => $schemas,
            'pageLabels' => array_map(static fn(array $page): string => $page['label'], ContentSchema::schemaPages()),
            'searchTerm' => $search,
            'searchLabel' => Translator::translate('admin_pages.content_search'),
            'contentLanguage' => $language,
            'languages' => $this->languages->all(),
        ]);
    }

    public function toggleVisibility(string $key): void
    {
        $this->verifyCsrf();
        $this->contentRepository->toggleVisibility($key, $this->contentLanguage());
        $this->flash('success', Translator::translate('admin_pages.content_visibility'));
        $this->redirect('/admin/contents');
    }

    public function edit(string $key): void
    {
        $language = $this->contentLanguage();
        $row = $this->contentRepository->findRawByKey($key, $language);
        $schema = ContentSchema::get($key);

        if ($schema === null) {
            $this->flash('error', Translator::translate('admin_pages.content_edit_missing'));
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
            'page_key' => (string) ($row['page_key'] ?? ($schema['pageKey'] ?? '')),
        ];

        $this->renderAdmin('admin/contents/form.php', [
            'pageTitle' => Translator::translate('admin_pages.content_edit', ['name' => $schema['label']]) . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.content_edit', ['name' => $schema['label']]),
            'activeMenu' => 'contents',
            'sectionData' => $data,
            'schema' => $schema,
            'contentLanguage' => $language,
            'languages' => $this->languages->all(),
        ]);
    }

    public function update(string $key): void
    {
        $this->verifyCsrf();

        try {
            if (!$this->contentService->saveForm($key, $_POST, $_FILES)) {
                $this->flash('error', Translator::translate('admin_pages.content_missing'));
                $this->redirect('/admin/contents');
                return;
            }
            $this->flash('success', Translator::translate('admin_pages.content_saved'));
        } catch (AppException $e) {
            $this->flash('error', Translator::translate('admin_pages.content_save_failed', ['message' => $e->getMessage()]));
        }

        $this->redirect('/admin/contents/edit/' . $key);
    }

    private function contentLanguage(): string
    {
        $code = $this->selectedLanguageCode();
        return $code !== null && $this->languages->find($code) !== null
            ? $code : RequestLanguage::DEFAULT;
    }
}
