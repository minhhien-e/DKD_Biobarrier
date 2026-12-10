<?php
interface SeoMetaServiceInterface { public function all(): array; public function find(int $id): ?SeoMeta; public function findByPageKey(string $key): ?SeoMeta; public function save(array $data, ?int $id=null): bool; public function delete(int $id): bool; }
