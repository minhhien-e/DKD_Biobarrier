<?php

class SlugGenerator
{
    public static function isReservedPublicSlug(string $slug): bool
    {
        return in_array(strtolower($slug), ['admin', 'gioi-thieu', 'san-pham', 'tin-tuc', 'index.php', 'robots.txt', 'sitemap.xml'], true);
    }

    public static function candidate(mixed $slug, string $source): string
    {
        if (!is_string($slug)) {
            throw new ValidationException(Translator::translate('feedback.slug_invalid'), ['slug' => Translator::translate('validation.slug_text')]);
        }
        $candidate = trim($slug);
        if ($candidate === '') {
            $candidate = rtrim(substr(self::fromText($source), 0, 255), '-');
        }
        if (strlen($candidate) > 255 || !preg_match('/^[a-z0-9][a-z0-9._-]*$/iD', $candidate)) {
            throw new ValidationException(Translator::translate('feedback.slug_invalid'), [
                'slug' => Translator::translate('validation.slug_format'),
            ]);
        }
        return $candidate;
    }

    /** @param array{slug: string, error: ?string} $result */
    public static function requireAvailable(array $result): string
    {
        if ($result['error'] !== null) {
            throw new ValidationException($result['error'], ['slug' => $result['error']]);
        }
        return $result['slug'];
    }

    public static function fromText(string $text): string
    {
        $map = [
            'à' => 'a', 'á' => 'a', 'ạ' => 'a', 'ả' => 'a', 'ã' => 'a', 'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ậ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ặ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a',
            'è' => 'e', 'é' => 'e', 'ẹ' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ệ' => 'e', 'ể' => 'e', 'ễ' => 'e',
            'ì' => 'i', 'í' => 'i', 'ị' => 'i', 'ỉ' => 'i', 'ĩ' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ọ' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ộ' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ợ' => 'o', 'ở' => 'o', 'ỡ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'ụ' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ự' => 'u', 'ử' => 'u', 'ữ' => 'u',
            'ỳ' => 'y', 'ý' => 'y', 'ỵ' => 'y', 'ỷ' => 'y', 'ỹ' => 'y',
            'đ' => 'd',
        ];
        $str = mb_strtolower(trim($text), 'UTF-8');
        $str = strtr($str, $map);
        $str = preg_replace('/[^a-z0-9]+/', '-', $str);
        return trim((string) $str, '-') ?: ('item-' . time());
    }
}
