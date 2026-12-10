<?php

class NewsRepository extends BasePdoRepository implements NewsRepositoryInterface, AdminNewsRepositoryInterface
{
    protected string $table = 'news';

    public function search(string $term): array
    {
        return $this->findTextMatches('title', $term);
    }

    public function findById(int $id): ?News
    {
        $row = $this->findRow('id', $id);
        return $row === null ? null : $this->hydrate($row);
    }

    public function findBySlug(string $slug): ?News
    {
        $row = $this->findRow('slug', $slug);
        return $row === null ? null : $this->hydrate($row);
    }

    protected function hydrate(array $row): News
    {
        return new News(
            id: (int) $row['id'],
            title: (string) $row['title'],
            description: (string) ($row['description'] ?? ''),
            image: $this->resolveUrl($row['image'] ?? ''),
            slug: (string) $row['slug'],
            publishedAt: (string) ($row['published_at'] ?? ''),
            location: (string) ($row['location'] ?? ''),
            content: (string) ($row['content'] ?? '')
        );
    }
}
