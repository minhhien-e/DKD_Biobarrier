<?php

class AdminCategoryList
{
    public static function filter(array $roots, ?int $rootId): array
    {
        return [
            'name' => 'category_id',
            'label' => 'Danh mục gốc',
            'selected' => $rootId,
            'options' => array_column($roots, 'name', 'id'),
        ];
    }

    /** @param callable(string, ?array): array $search */
    public static function build(array $tree, string $term, ?int $rootId, callable $search): array
    {
        $roots = BaseTreeEntity::indexRoots($tree);
        if ($rootId === null && $term === '') {
            $rows = iterator_to_array(BaseTreeEntity::walkTree($tree), false);
        } else {
            $root = $roots[$rootId] ?? null;
            $ids = $rootId === null ? null : ($root === null ? [] : [$rootId, ...array_column($root->children, 'id')]);
            $rows = array_map(
                static fn(BaseTreeEntity $category): array => [
                    'node' => $category,
                    'depth' => (int) ($rootId !== null && $category->parentId === $rootId),
                ],
                $search($term, $ids)
            );
            usort($rows, static fn(array $a, array $b): int => $a['depth'] <=> $b['depth']);
        }

        $groups = [];
        foreach ($rows as $row) {
            $groupId = (int) ($row['node']->groupId ?? $row['node']->id);
            $groups[$groupId][] = $row;
        }

        return [
            'categoryRows' => $rows,
            'categoryGroups' => $groups,
            'listFilter' => self::filter($roots, $rootId),
        ];
    }
}
