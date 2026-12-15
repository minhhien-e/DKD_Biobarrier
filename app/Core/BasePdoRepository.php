<?php

abstract class BasePdoRepository
{
    protected PDO $pdo;
    protected string $table;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Chuyển 1 dòng dữ liệu từ MySQL sang Entity tương ứng.
     *
     * @param array<string, mixed> $row
     */
    abstract protected function hydrate(array $row): object;

    public function findAll(?int $limit = null, ?string $language = null): array
    {
        $where = $language === null ? '' : "WHERE `{$this->table}`.language_code = :language";
        $params = $language === null ? [] : ['language' => $language];

        return $this->findRows($where, $params, $limit);
    }

    protected function orderBySql(): string
    {
        return "`{$this->table}`.id ASC";
    }

    protected function findRows(string $where, array $params, ?int $limit = null): array
    {
        $sql = $this->selectSql() . " {$where} ORDER BY " . $this->orderBySql();
        $limited = $limit !== null && $limit > 0;
        $statement = $this->pdo->prepare($sql . ($limited ? ' LIMIT :limit' : ''));
        foreach ($params as $key => $value) {
            $statement->bindValue(is_int($key) ? $key + 1 : $key, $value);
        }
        if ($limited) {
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        }
        $statement->execute();

        return array_map($this->hydrate(...), $statement->fetchAll());
    }

    protected function selectSql(): string
    {
        return "SELECT * FROM `{$this->table}`";
    }

    /** @param int[]|null $filterIds */
    protected function findTextMatches(
        string $column,
        string $term,
        ?string $filterColumn = null,
        ?array $filterIds = null,
        ?string $language = null
    ): array
    {
        if ($filterIds === []) {
            return [];
        }

        $where = [];
        $params = [];
        if ($language !== null) {
            $where[] = "`{$this->table}`.language_code = ?";
            $params[] = $language;
        }
        if ($term !== '') {
            $where[] = SqlLike::match("`{$this->table}`.`{$column}`");
            $params[] = SqlLike::contains($term);
        }
        if ($filterColumn !== null && $filterIds !== null) {
            $placeholders = implode(', ', array_fill(0, count($filterIds), '?'));
            $where[] = "`{$this->table}`.`{$filterColumn}` IN ({$placeholders})";
            array_push($params, ...$filterIds);
        }
        if ($where === []) {
            return $this->findAll();
        }

        $sql = $this->selectSql() . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $this->orderBySql();
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return array_map($this->hydrate(...), $statement->fetchAll());
    }

    /** @return array<string, mixed>|null */
    protected function findRow(string $column, int|string $value, ?string $language = null): ?array
    {
        $sql = $this->selectSql() . " WHERE `{$this->table}`.`{$column}` = :value";
        $params = ['value' => $value];
        if ($language !== null) {
            $sql .= " AND `{$this->table}`.language_code = :language";
            $params['language'] = $language;
        }
        $stmt = $this->pdo->prepare($sql . " ORDER BY `{$this->table}`.id LIMIT 1");
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $columns = array_keys($data);
        $colSql = implode(', ', array_map(fn(string $c) => "`{$c}`", $columns));
        $paramSql = implode(', ', array_map(fn(string $c) => ":{$c}", $columns));

        $stmt = $this->pdo->prepare("INSERT INTO `{$this->table}` ({$colSql}) VALUES ({$paramSql})");
        $params = [];
        foreach ($data as $key => $value) {
            $params[":{$key}"] = $value;
        }
        $stmt->execute($params);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $sets = implode(', ', array_map(fn(string $c) => "`{$c}` = :{$c}", array_keys($data)));
        $stmt = $this->pdo->prepare("UPDATE `{$this->table}` SET {$sets} WHERE id = :id");

        $params = [':id' => $id];
        foreach ($data as $key => $value) {
            $params[":{$key}"] = $value;
        }

        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /** @param int[] $ids */
    public function deleteMany(array $ids): int
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id > 0)));
        if ($cleanIds === []) {
            return 0;
        }

        $placeholders = implode(', ', array_fill(0, count($cleanIds), '?'));
        $stmt = $this->pdo->prepare("DELETE FROM `{$this->table}` WHERE `id` IN ({$placeholders})");
        $stmt->execute($cleanIds);

        return $stmt->rowCount();
    }

    /**
     * Chuẩn hóa đường dẫn tương đối lưu trong DB (ví dụ: assets/images/a.png hoặc /gioi-thieu)
     * thành URL đầy đủ theo APP_URL hiện tại.
     */
    protected function resolveUrl(?string $path): string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }
        if (
            str_starts_with($path, 'http://')
            || str_starts_with($path, 'https://')
            || str_starts_with($path, 'tel:')
            || str_starts_with($path, 'mailto:')
            || str_starts_with($path, '#')
        ) {
            return $path;
        }

        return APP_URL . '/' . ltrim($path, '/');
    }
}
