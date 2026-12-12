<?php

interface LanguageRepositoryInterface
{
    /** @return list<Language> */
    public function findAll(): array;
}
