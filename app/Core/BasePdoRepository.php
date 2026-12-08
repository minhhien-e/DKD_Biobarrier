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

    public function findAll(?int $limit = null): array
    {
        $sql = "SELECT * FROM `{$this->table}` ORDER BY id ASC";
        if ($limit !== null && $limit > 0) {
            $sql .= ' LIMIT :limit';
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $this->pdo->query($sql);
        }

        return array_map(fn(array $row) => $this->hydrate($row), $stmt->fetchAll());
    }

    public function findById(int $id): ?object
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    public function findBySlug(string $slug): ?object
    {
        $stmt = $this->pdo->prepare("SELECT * FROM `{$this->table}` WHERE slug = :slug LIMIT 1");
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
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
