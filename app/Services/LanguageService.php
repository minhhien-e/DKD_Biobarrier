<?php

final class LanguageService
{
    /** @var array<string, Language>|null */
    private ?array $languages = null;

    public function __construct(private LanguageRepositoryInterface $repository)
    {
    }

    /** @return list<Language> */
    public function all(): array
    {
        return array_values($this->catalog());
    }

    public function find(string $code): ?Language
    {
        return $this->catalog()[$code] ?? null;
    }

    public function requireCode(mixed $code): string
    {
        if (!is_string($code) || $this->find($code) === null) {
            throw new ValidationException(Translator::translate('validation.language_invalid'), ['language_code' => Translator::translate('validation.choose_language')]);
        }

        return $code;
    }

    public function forContent(array $input, ?string $existingCode): string
    {
        $code = array_key_exists('language_code', $input) ? $input['language_code'] : ($existingCode ?? RequestLanguage::DEFAULT);

        return $this->requireCode($code);
    }

    /** @return array<string, Language> */
    private function catalog(): array
    {
        return $this->languages ??= array_column($this->repository->findAll(), null, 'code');
    }
}
