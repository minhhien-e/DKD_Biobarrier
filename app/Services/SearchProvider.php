<?php

class SearchProvider implements SearchProviderInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function search(string $table, array $columns, string $term, int $limit): array
    {
        $allowedTables = ['products', 'categories', 'news'];
        if (!in_array($table, $allowedTables, true) || $columns === []) {
            return [];
        }

        $conditions = implode(' OR ', array_map(
            static fn(string $column): string => "`$column` LIKE :term",
            $columns
        ));
        try {
            $stmt = $this->pdo->prepare(
                "SELECT * FROM `$table` WHERE $conditions ORDER BY `id` DESC LIMIT :limit"
            );
        } catch (PDOException $exception) {
            // Cho phép autocomplete hoạt động trước khi migration bổ sung cột mới được chạy.
            if ($table !== 'products' || !in_array('short_description', $columns, true)) {
                throw $exception;
            }
            $columns = array_values(array_diff($columns, ['short_description']));
            $conditions = implode(' OR ', array_map(
                static fn(string $column): string => "`$column` LIKE :term",
                $columns
            ));
            $stmt = $this->pdo->prepare(
                "SELECT * FROM `products` WHERE $conditions ORDER BY `id` DESC LIMIT :limit"
            );
        }
        $stmt->bindValue(':term', '%' . $term . '%', PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
