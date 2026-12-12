<?php

final readonly class Language
{
    public function __construct(
        public string $code,
        public string $name,
        public string $locale
    ) {
    }

    public function htmlTag(): string
    {
        return str_replace('_', '-', $this->locale);
    }
}
