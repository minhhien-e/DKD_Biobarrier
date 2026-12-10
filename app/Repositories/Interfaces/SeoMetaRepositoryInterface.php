<?php
interface SeoMetaRepositoryInterface { public function findAll(): array; public function findById(int $id): ?SeoMeta; public function findByPageKey(string $key): ?SeoMeta; public function save(array $data, ?int $id = null): bool; public function delete(int $id): bool; }
