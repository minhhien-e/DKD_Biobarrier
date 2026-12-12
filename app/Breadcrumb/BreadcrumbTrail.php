<?php

final class BreadcrumbTrail
{
    /** @var list<BreadcrumbItem> */
    private array $items = [];

    public static function make(): self
    {
        return new self();
    }

    public function add(string $label, string $url): self
    {
        $label = trim($label);
        if ($label !== '') {
            $this->items[] = new BreadcrumbItem($label, $url);
        }

        return $this;
    }

    /** @param list<Category|NewsCategory> $categories */
    public function addCategories(array $categories, ?int $excludeId = null): self
    {
        foreach ($categories as $category) {
            if ($excludeId !== null && $category->id === $excludeId) {
                continue;
            }

            $this->add($category->name, entity_url($category));
        }

        return $this;
    }

    /** @return list<BreadcrumbItem> */
    public function items(): array
    {
        return $this->items;
    }
}
