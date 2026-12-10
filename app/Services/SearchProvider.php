<?php

class SearchProvider implements SearchProviderInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function search(string $table, array $columns, string $term, int $limit): array
    {
        $allowedColumns = [
            'products' => ['name', 'slug', 'description', 'short_description'],
            'categories' => ['name', 'slug', 'description'],
            'news' => ['title', 'slug', 'description', 'content'],
        ];
        if (!isset($allowedColumns[$table]) || $columns === [] || $limit < 1 || array_diff($columns, $allowedColumns[$table])) {
            return [];
        }

        $conditions = SqlLike::any(array_map(static fn(string $column): string => "`$column`", $columns));
        $stmt = $this->pdo->prepare("SELECT * FROM `$table` WHERE $conditions ORDER BY `id` DESC LIMIT ?");
        $pattern = SqlLike::contains($term);
        for ($i = 1; $i <= count($columns); $i++) {
            $stmt->bindValue($i, $pattern, PDO::PARAM_STR);
        }
        $stmt->bindValue(count($columns) + 1, $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
