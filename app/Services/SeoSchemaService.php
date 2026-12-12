<?php

class SeoSchemaService
{
    /** @param array<string, SchemaBuilder> $builders Keys are SeoSchemaType values. */
    public function __construct(
        private SeoSchemaRepository $repository,
        private array $builders
    ) {
    }

    /** @param list<BreadcrumbItem> $breadcrumbs */
    public function forTarget(SeoSchemaType $type, string $targetKey, ?BaseEntity $entity = null, array $breadcrumbs = []): ?string
    {
        if (!$this->isValidTarget($type, $targetKey)) {
            return null;
        }

        $entry = $this->repository->findForTarget($type, $targetKey);
        if ($entry !== null && !$entry->isActive) {
            return null;
        }
        $document = $entry === null
            ? $this->build($type, $entity, $targetKey)
            : $this->decodeDocument($entry->jsonLd);
        if (count($breadcrumbs) > 1) {
            $document = $this->withBreadcrumb($document, $breadcrumbs);
        }

        return $document === null ? null : $this->encodeDocument($document);
    }

    /** @param list<BreadcrumbItem> $breadcrumbs */
    private function withBreadcrumb(array|object|null $document, array $breadcrumbs): array
    {
        $items = [];
        foreach ($breadcrumbs as $index => $item) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item->label,
                'item' => $item->url,
            ];
        }

        $list = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
        $nodes = $document === null ? [] : (is_array($document) && array_is_list($document) ? $document : [$document]);

        return [...$this->withoutBreadcrumbs($nodes), $list];
    }

    private function withoutBreadcrumbs(array $nodes): array
    {
        $result = [];
        foreach ($nodes as $node) {
            $fields = (array) $node;
            if (in_array('BreadcrumbList', (array) ($fields['@type'] ?? []), true)) {
                continue;
            }
            unset($fields['breadcrumb']);
            if (is_array($fields['@graph'] ?? null)) {
                $fields['@graph'] = $this->withoutBreadcrumbs($fields['@graph']);
            }
            $result[] = $fields;
        }

        return $result;
    }

    /** @return array<string, mixed>|null */
    public function build(SeoSchemaType $type, ?BaseEntity $entity = null, string $targetKey = ''): ?array
    {
        if (($type === SeoSchemaType::Page && $targetKey === '') || ($type !== SeoSchemaType::Page && $entity === null)) {
            return null;
        }

        $builder = $this->builders[$type->value] ?? null;
        return $builder?->getType() === $type ? $builder->build($entity, $targetKey) : null;
    }

    public function findForTarget(SeoSchemaType $type, string $targetKey): ?SeoSchema
    {
        return $this->isValidTarget($type, $targetKey) ? $this->repository->findForTarget($type, $targetKey) : null;
    }

    public function findAllByTarget(): array
    {
        return $this->repository->findAllByTarget();
    }

    public function isValidDocument(string $jsonLd): bool
    {
        $document = $this->decodeDocument($jsonLd);
        return $document !== null && $this->encodeDocument($document) !== null;
    }

    public function saveForTarget(SeoSchemaType $type, string $targetKey, string $jsonLd): bool
    {
        $document = $this->decodeDocument($jsonLd);
        return $this->isValidTarget($type, $targetKey)
            && $document !== null
            && $this->encodeDocument($document) !== null
            && $this->repository->saveForTarget($type, $targetKey, $jsonLd);
    }

    public function useGeneratedForTarget(SeoSchemaType $type, string $targetKey): bool
    {
        return $this->isValidTarget($type, $targetKey) && $this->repository->deleteForTarget($type, $targetKey);
    }

    private function isValidTarget(SeoSchemaType $type, string $targetKey): bool
    {
        return $type === SeoSchemaType::Page ? $targetKey !== '' : preg_match('/^[1-9][0-9]*$/D', $targetKey) === 1;
    }

    private function decodeDocument(string $jsonLd): array|object|null
    {
        $document = json_decode($jsonLd);
        $nodes = is_array($document) ? $document : [$document];
        if ($nodes === []) {
            return null;
        }
        foreach ($nodes as $node) {
            if (!$node instanceof stdClass || get_object_vars($node) === []) {
                return null;
            }
        }

        return $document;
    }

    private function encodeDocument(array|object $document): ?string
    {
        // Keep JSON valid inside a script element even if a field contains </script>.
        $encoded = json_encode($document, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

        return $encoded === false ? null : $encoded;
    }
}
