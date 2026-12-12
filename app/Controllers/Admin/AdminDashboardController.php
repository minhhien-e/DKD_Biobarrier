<?php

class AdminDashboardController extends AdminBaseController
{
    private DashboardStatsProvider $statsProvider;

    public function __construct(
        DashboardStatsProvider $statsProvider
    ) {
        parent::__construct();
        $this->statsProvider = $statsProvider;
    }

    public function index(): void
    {
        $labels = [
            'categories' => Translator::translate('admin_pages.categories_dashboard'),
            'products' => Translator::translate('admin.products'),
            'news' => Translator::translate('admin.news'),
            'reviews' => Translator::translate('admin.reviews'),
            'site_contents' => Translator::translate('admin.content'),
            'leads' => Translator::translate('admin.leads'),
        ];

        $counts = $this->statsProvider->getCounts();
        $stats = [];
        foreach ($labels as $key => $label) {
            $stats[$key] = ['label' => $label, 'count' => $counts[$key]];
        }

        $this->renderAdmin('admin/dashboard.php', [
            'pageTitle' => Translator::translate('admin_pages.dashboard') . ' ' . APP_NAME,
            'activeMenu' => 'dashboard',
            'stats' => $stats,
        ]);
    }
}
