<?php

class SeoAdminQuery
{
    public const PATH = '/admin/seo';

    public static function filters(array $input): array
    {
        $q = $input['q'] ?? '';
        $type = $input['type'] ?? '';
        $issue = $input['issue'] ?? '';
        $page = filter_var($input['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return [
            'q' => is_string($q) ? mb_substr(trim($q), 0, 200) : '',
            'type' => is_string($type) && isset(SeoAuditService::TYPES[$type]) ? $type : '',
            'issue' => is_string($issue) && isset(SeoAuditService::ISSUES[$issue]) ? $issue : '',
            'page' => $page === false ? 1 : $page,
        ];
    }

    public static function context(mixed $value): string
    {
        if (!is_string($value) || $value === '' || strlen($value) > 3000) {
            return '';
        }
        parse_str($value, $filters);
        return http_build_query(self::filters($filters));
    }

    public static function editorPath(string $path, string $context, string $anchor): string
    {
        $sep = str_contains($path, '?') ? '&' : '?';
        return $path . ($context === '' ? '' : $sep . http_build_query(['seo_context' => $context])) . '#' . $anchor;
    }
}
