<?php

abstract class BaseTreeEntity extends BaseEntity
{
    /** @var static[] */
    public array $children = [];

    public function __construct(?int $id = null, public ?int $parentId = null)
    {
        parent::__construct($id);
    }

    /**
     * @param static[] $entities
     * @return static[]
     */
    public static function buildTree(array $entities): array
    {
        $nodes = self::indexById($entities);
        $childrenByParent = [];
        $rootIds = [];

        foreach ($nodes as $id => $node) {
            if (isset($nodes[$node->parentId])) {
                $childrenByParent[$node->parentId][] = $id;
            } else {
                $rootIds[] = $id;
            }
        }

        $build = function (int $id) use (&$build, &$nodes, $childrenByParent): ?self {
            if (!isset($nodes[$id])) {
                return null;
            }

            $node = clone $nodes[$id];
            unset($nodes[$id]);
            $node->children = [];

            foreach ($childrenByParent[$id] ?? [] as $childId) {
                $child = $build($childId);
                if ($child !== null) {
                    $node->children[] = $child;
                }
            }

            return $node;
        };

        $tree = [];
        // Include disconnected branches even if legacy data contains a cycle.
        foreach ([...$rootIds, ...array_keys($nodes)] as $id) {
            $root = $build($id);
            if ($root !== null) {
                $tree[] = $root;
            }
        }

        return $tree;
    }

    /**
     * @param static[] $entities
     * @return static[] Path from the root to the requested entity.
     */
    public static function pathTo(array $entities, int $id): array
    {
        $nodes = self::indexById($entities);
        $path = [];
        while (isset($nodes[$id])) {
            $node = $nodes[$id];
            unset($nodes[$id]);
            $path[] = $node;
            $id = $node->parentId;
        }

        return array_reverse($path);
    }

    /**
     * @param static[] $tree
     * @return iterable<array{node: static, depth: int}>
     */
    public static function walkTree(array $tree, ?int $excludedId = null, int $depth = 0): iterable
    {
        foreach ($tree as $node) {
            if ($excludedId !== null && $node->id === $excludedId) {
                continue;
            }

            yield ['node' => $node, 'depth' => $depth];
            yield from static::walkTree($node->children, $excludedId, $depth + 1);
        }
    }

    /** @return int[] */
    public function getSubtreeIds(): array
    {
        $ids = [];
        foreach (static::walkTree([$this]) as ['node' => $node]) {
            if ($node->id !== null) {
                $ids[] = $node->id;
            }
        }
        return $ids;
    }

    /**
     * @param static[] $tree
     * @return array<int, static>
     */
    public static function indexRoots(array $tree): array
    {
        return array_column(array_filter($tree, static fn(self $node): bool => $node->parentId === null), null, 'id');
    }

    /** @param static[] $entities */
    private static function indexById(array $entities): array
    {
        $nodes = [];
        foreach ($entities as $entity) {
            if ($entity->id !== null) {
                $nodes[$entity->id] = $entity;
            }
        }

        return $nodes;
    }
}
