<?php

class PdoDashboardStatsProvider implements DashboardStatsProvider
{
    public function __construct(private PDO $pdo)
    {
    }

    public function getCounts(): array
    {
        $counts = [];
        foreach (['categories', 'products', 'news', 'reviews', 'site_contents', 'leads'] as $table) {
            $counts[$table] = (int) $this->pdo->query("SELECT COUNT(*) FROM " . $table)->fetchColumn();
        }

        return $counts;
    }
}
