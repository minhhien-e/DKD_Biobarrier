<?php

class NewsCategoryRepository extends BaseTreePdoRepository
{
    use GroupedContentRepository;

    protected string $table = 'news_categories';
    protected string $groupTable = 'news_category_groups';

    public function findById(int $id): ?NewsCategory
    {
        $row = $this->findRow('id', $id);
        return $row === null ? null : $this->hydrate($row);
    }

    public function findBySlug(string $slug, ?string $language = null): ?NewsCategory
    {
        $row = $this->findRow('slug', $slug, $language);
        return $row === null ? null : $this->hydrate($row);
    }

    public function search(string $term, ?array $ids = null): array
    {
        return $this->findTextMatches('name', $term, 'id', $ids);
    }

    protected function hydrate(array $row): NewsCategory
    {
        $category = new NewsCategory(
            id: (int) $row['id'],
            name: (string) $row['name'],
            description: (string) $row['description'],
            image: $this->resolveUrl($row['image']),
            slug: (string) $row['slug'],
            parentId: isset($row['parent_id']) ? (int) $row['parent_id'] : null
        );
        $category->languageCode = (string) $row['language_code'];
        $category->groupId = (int) $row['group_id'];

        return $category;
    }
}
