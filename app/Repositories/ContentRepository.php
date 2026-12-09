<?php

class ContentRepository implements ContentRepositoryInterface, AdminContentRepositoryInterface
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getByKey(string $key): ?ContentSection
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `site_contents` WHERE section_key = :key LIMIT 1');
        $stmt->execute([':key' => $key]);
        $row = $stmt->fetch();

        return $row ? $this->hydrate($row) : null;
    }

    /** @return array<int, array<string, mixed>> */
    public function findAllRaw(): array
    {
        return $this->pdo->query('SELECT * FROM `site_contents` ORDER BY id ASC')->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function findRawByKey(string $key): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM `site_contents` WHERE section_key = :key LIMIT 1');
        $stmt->execute([':key' => $key]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function toggleVisibility(string $key): bool
    {
        $stmt = $this->pdo->prepare('UPDATE `site_contents` SET `is_visible` = IF(`is_visible` = 1, 0, 1) WHERE `section_key` = :key');
        return $stmt->execute([':key' => $key]);
    }

    /**
     * Cập nhật hoặc tạo mới 1 section tĩnh (dùng cho trang Admin).
     *
     * @param array<string, mixed> $data
     */
    public function upsert(string $key, array $data): bool
    {
        $sql = 'INSERT INTO `site_contents` (`section_key`, `title`, `subtitle`, `paragraphs`, `quote`, `image`, `meta`, `is_visible`)
                VALUES (:section_key, :title, :subtitle, :paragraphs, :quote, :image, :meta, :is_visible)
                ON DUPLICATE KEY UPDATE
                    `title` = VALUES(`title`),
                    `subtitle` = VALUES(`subtitle`),
                    `paragraphs` = VALUES(`paragraphs`),
                    `quote` = VALUES(`quote`),
                    `image` = VALUES(`image`),
                    `meta` = VALUES(`meta`),
                    `is_visible` = VALUES(`is_visible`)';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':section_key' => $key,
            ':title' => $data['title'] ?? '',
            ':subtitle' => $data['subtitle'] ?? '',
            ':paragraphs' => json_encode($data['paragraphs'] ?? [], JSON_UNESCAPED_UNICODE),
            ':quote' => $data['quote'] ?? '',
            ':image' => $data['image'] ?? '',
            ':meta' => json_encode($data['meta'] ?? [], JSON_UNESCAPED_UNICODE),
            ':is_visible' => isset($data['is_visible']) ? (int) $data['is_visible'] : 1,
        ]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): ContentSection
    {
        $paragraphs = json_decode((string) ($row['paragraphs'] ?? '[]'), true);
        $meta = json_decode((string) ($row['meta'] ?? '[]'), true);
        $meta = is_array($meta) ? $this->resolveArrayUrls($meta) : [];

        return new ContentSection(
            key: (string) $row['section_key'],
            title: (string) ($row['title'] ?? ''),
            subtitle: (string) ($row['subtitle'] ?? ''),
            paragraphs: is_array($paragraphs) ? $paragraphs : [],
            quote: (string) ($row['quote'] ?? ''),
            image: $this->resolveUrl($row['image'] ?? ''),
            meta: $meta
        );
    }

    /**
     * Đệ quy chuẩn hóa các key chứa đường dẫn ảnh/link nội bộ trong JSON (image, icon, url, imageUrl).
     *
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private function resolveArrayUrls(array $data): array
    {
        $urlKeys = ['image', 'icon', 'url', 'imageUrl'];

        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $data[$k] = $this->resolveArrayUrls($v);
            } elseif (is_string($k) && in_array($k, $urlKeys, true) && is_string($v)) {
                $data[$k] = $this->resolveUrl($v);
            }
        }

        return $data;
    }

    private function resolveUrl(?string $path): string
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
