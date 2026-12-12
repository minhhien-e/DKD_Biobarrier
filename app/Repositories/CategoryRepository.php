<?php

class CategoryRepository extends BaseTreePdoRepository implements CategoryRepositoryInterface, AdminCategoryRepositoryInterface
{
    use GroupedContentRepository;

    protected string $table = 'categories';
    protected string $groupTable = 'category_groups';

    public function search(string $term, ?array $ids = null): array
    {
        return $this->findTextMatches('name', $term, 'id', $ids);
    }

    public function findById(int $id): ?Category
    {
        $row = $this->findRow('id', $id);
        return $row === null ? null : $this->hydrate($row);
    }

    public function findBySlug(string $slug, ?string $language = null): ?Category
    {
        $sql = 'SELECT * FROM categories WHERE slug = :slug';
        $params = ['slug' => $slug, 'language' => $language ?? RequestLanguage::DEFAULT];
        $sql .= $language === null
            ? ' ORDER BY (language_code = :language) DESC, id'
            : ' AND language_code = :language';
        $statement = $this->pdo->prepare($sql . ' LIMIT 1');
        $statement->execute($params);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function findChildren(int $parentId, ?string $language = null): array
    {
        $sql = 'SELECT * FROM categories WHERE parent_id = :parent_id';
        $params = ['parent_id' => $parentId];
        if ($language !== null) {
            $sql .= ' AND language_code = :language';
            $params['language'] = $language;
        }
        $statement = $this->pdo->prepare($sql . ' ORDER BY id');
        $statement->execute($params);

        return array_map($this->hydrate(...), $statement->fetchAll());
    }

    protected function hydrate(array $row): Category
    {
        $category = new Category(
            id: (int) $row['id'],
            name: (string) $row['name'],
            description: (string) ($row['description'] ?? ''),
            image: $this->resolveUrl($row['image'] ?? ''),
            slug: (string) $row['slug'],
            parentId: isset($row['parent_id']) ? (int) $row['parent_id'] : null,
            languageCode: (string) $row['language_code']
        );
        $category->groupId = (int) $row['group_id'];

        return $category;
    }
}
