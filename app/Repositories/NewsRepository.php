<?php

class NewsRepository extends BasePdoRepository implements NewsRepositoryInterface, AdminNewsRepositoryInterface
{
    use GroupedContentRepository;

    protected string $table = 'news';
    protected string $groupTable = 'news_groups';

    public function search(string $term, ?array $categoryIds = null, ?string $language = null): array
    {
        return $this->findTextMatches('title', $term, 'category_id', $categoryIds, $language);
    }

    protected function selectSql(): string
    {
        return 'SELECT news.*, news_categories.name AS category_name
                FROM news LEFT JOIN news_categories
                    ON news_categories.id = news.category_id AND news_categories.language_code = news.language_code';
    }

    public function findById(int $id): ?News
    {
        $row = $this->findRow('id', $id);
        return $row === null ? null : $this->hydrate($row);
    }

    public function findBySlug(string $slug, ?string $language = null): ?News
    {
        $row = $this->findRow('slug', $slug, $language);
        return $row === null ? null : $this->hydrate($row);
    }

    protected function hydrate(array $row): News
    {
        $news = new News(
            id: (int) $row['id'],
            title: (string) $row['title'],
            description: (string) ($row['description'] ?? ''),
            image: $this->resolveUrl($row['image'] ?? ''),
            slug: (string) $row['slug'],
            publishedAt: (string) ($row['published_at'] ?? ''),
            location: (string) ($row['location'] ?? ''),
            content: (string) ($row['content'] ?? ''),
            categoryId: isset($row['category_id']) ? (int) $row['category_id'] : null,
            categoryName: (string) ($row['category_name'] ?? '')
        );
        $news->languageCode = (string) $row['language_code'];
        $news->groupId = (int) $row['group_id'];

        return $news;
    }
}
