<?php

class AdminDashboardController extends AdminBaseController
{
    private PDO $pdo;

    public function __construct(
        LayoutServiceInterface $layoutService,
        PDO $pdo
    ) {
        parent::__construct($layoutService);
        $this->pdo = $pdo;
    }

    public function index(): void
    {
        $tables = [
            'categories' => 'Danh mục',
            'products' => 'Sản phẩm',
            'news' => 'Tin tức / Blog',
            'reviews' => 'Đánh giá',
            'site_contents' => 'Nội dung tĩnh',
            'leads' => 'Khách liên hệ',
        ];

        $stats = [];
        foreach ($tables as $table => $label) {
            $count = (int) $this->pdo->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
            $stats[$table] = ['label' => $label, 'count' => $count];
        }

        $this->renderAdmin('admin/dashboard.php', [
            'pageTitle' => 'Dashboard - Quản trị ' . APP_NAME,
            'activeMenu' => 'dashboard',
            'stats' => $stats,
        ]);
    }
}
