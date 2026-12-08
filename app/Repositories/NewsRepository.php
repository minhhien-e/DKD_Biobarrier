<?php

class NewsRepository extends BasePdoRepository implements NewsRepositoryInterface, WritableRepositoryInterface
{
    protected string $table = 'news';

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
