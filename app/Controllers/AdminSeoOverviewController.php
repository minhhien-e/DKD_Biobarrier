<?php

class AdminSeoOverviewController extends AdminBaseController
{
    public function __construct(
        private SeoInventory $inventory,
        private AdminSeoEditor $editor,
        private SeoInspector $inspector
    ) {
        parent::__construct();
    }

    public function index(): void
    {
        $filters = SeoAdminQuery::filters($_GET);
        $rows = array_filter($this->inventory->rows(), static function (array $row) use ($filters): bool {
            $target = $row['target'];
            return ($filters['type'] === '' || $target->type->value === $filters['type'])
                && ($filters['issue'] === '' || in_array($filters['issue'], $row['issues'], true))
                && ($filters['q'] === '' || mb_stripos($target->label . ' ' . $target->url, $filters['q'], 0, 'UTF-8') !== false);
        });
        $total = count($rows);
        $perPage = 20;
        $pages = max(1, (int) ceil($total / $perPage));
        $filters['page'] = min($pages, $filters['page']);
        $this->renderAdmin('admin/seo/index.php', [
            'pageTitle' => 'Tổng quan SEO - ' . APP_NAME,
            'pageHeading' => 'Tổng quan SEO',
            'activeMenu' => 'seo',
            'filters' => $filters,
            'rows' => array_slice($rows, ($filters['page'] - 1) * $perPage, $perPage),
            'total' => $total,
            'pages' => $pages,
            'seoContext' => http_build_query($filters),
        ]);
    }

    public function check(): void
    {
        $type = $_GET['type'] ?? '';
        $key = $_GET['key'] ?? '';
        $target = is_string($type) && is_string($key) ? $this->editor->findTarget($type, $key) : null;
        if ($target === null) {
            throw new NotFoundException('Đối tượng SEO', is_string($key) ? $key : '');
        }

        $result = $this->inspector->check($target);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        $this->renderAdmin('admin/seo/check.php', [
            'pageTitle' => 'Kiểm tra SEO - ' . APP_NAME,
            'pageHeading' => 'Kiểm tra SEO',
            'activeMenu' => 'seo',
            'target' => $target,
            'result' => $result,
            'seoContext' => SeoAdminQuery::context($_GET['seo_context'] ?? ''),
        ]);
    }
}
