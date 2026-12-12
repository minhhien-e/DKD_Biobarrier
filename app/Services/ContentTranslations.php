<?php

final class ContentTranslations
{
    public function __construct(
        private ProductRepositoryInterface $products,
        private CategoryRepositoryInterface $categories,
        private NewsRepositoryInterface $news,
        private NewsCategoryRepository $newsCategories,
        private LanguageService $languages
    ) {
    }

    /** @return array<string, string> */
    public function urls(?BaseEntity $entity): array
    {
        $urls = [];
        foreach ($this->variants($entity) as $translation) {
            $urls[$translation->languageCode] = entity_url($translation);
        }

        return $urls;
    }

    public function groupForSave(SeoSchemaType $type, array $input, ?BaseEntity $existing, string $language): ?int
    {
        if ($existing !== null) {
            if ($existing->languageCode !== $language) {
                $this->ensureAvailable($existing, $language);
            }
            return null;
        }
        if (!array_key_exists('translation_of', $input)) {
            return null;
        }

        $sourceId = filter_var($input['translation_of'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $source = $sourceId === false ? null : $this->source($type, $sourceId);
        if ($source === null || $source->groupId === null) {
            $message = Translator::translate('translation.source_missing');
            throw new ValidationException($message, ['translation_of' => $message]);
        }
        $this->ensureAvailable($source, $language);
        return $source->groupId;
    }

    private function ensureAvailable(BaseEntity $source, string $language): void
    {
        foreach ($this->variants($source) as $variant) {
            if ($variant->languageCode === $language) {
                $message = Translator::translate('translation.duplicate');
                throw new ValidationException($message, ['language_code' => $message]);
            }
        }

    }

    public function formData(SeoSchemaType $type, ?BaseEntity $entity = null, ?int $sourceId = null): array
    {
        $source = $sourceId === null ? null : $this->source($type, $sourceId);
        if ($sourceId !== null && $source === null) {
            $message = Translator::translate('translation.source_missing');
            throw new ValidationException($message, ['translation_of' => $message]);
        }

        $variants = array_column($this->variants($entity ?? $source), null, 'languageCode');
        $languages = $this->languages->all();
        return [
            'translationSource' => $source,
            'translationEntity' => $entity,
            'existingTranslations' => $variants,
            'translationLanguages' => array_values(array_filter($languages, static fn(Language $language): bool => !isset($variants[$language->code]))),
        ];
    }

    private function source(SeoSchemaType $type, int $id): ?BaseEntity
    {
        return match ($type) {
            SeoSchemaType::Product => $this->products->findById($id),
            SeoSchemaType::Category => $this->categories->findById($id),
            SeoSchemaType::News => $this->news->findById($id),
            SeoSchemaType::NewsCategory => $this->newsCategories->findById($id),
            SeoSchemaType::Page => null,
        };
    }

    /** @return list<Product|Category|News|NewsCategory> */
    private function variants(?BaseEntity $entity): array
    {
        $id = $entity->groupId ?? null;
        if ($id === null) {
            return [];
        }

        return match (true) {
            $entity instanceof Product => $this->products->findTranslations($id),
            $entity instanceof Category => $this->categories->findTranslations($id),
            $entity instanceof News => $this->news->findTranslations($id),
            $entity instanceof NewsCategory => $this->newsCategories->findTranslations($id),
            default => [],
        };
    }
}
