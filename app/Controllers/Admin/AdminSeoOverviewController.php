<?php

class AdminSeoOverviewController extends AdminBaseController
{
    public function __construct(
        private SeoAuditService $audit
    ) {
        parent::__construct();
    }

    public function index(): void
    {
        $filters = SeoAdminQuery::filters($_GET);
        $rows = array_filter($this->audit->auditAll(), static function (array $row) use ($filters): bool {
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
            'pageTitle' => Translator::translate('admin_pages.seo_overview') . ' - ' . APP_NAME,
            'pageHeading' => Translator::translate('admin_pages.seo_overview'),
            'activeMenu' => 'seo',
            'filters' => $filters,
            'rows' => array_slice($rows, ($filters['page'] - 1) * $perPage, $perPage),
            'total' => $total,
            'pages' => $pages,
            'seoContext' => http_build_query($filters),
        ]);
    }
}
