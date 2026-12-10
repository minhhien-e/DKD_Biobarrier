<?php

trait HasRichText
{
    public static function sanitizeRichText(string $html): string
    {
        return RichText::sanitize(trim($html));
    }

    public static function richTextToPlainText(string $html): string
    {
        return trim((string) preg_replace('/\s+/', ' ', strip_tags($html)));
    }

    public function getDescriptionHtml(): string
    {
        return self::sanitizeRichText((string) $this->description);
    }

    public function getDescriptionText(): string
    {
        return self::richTextToPlainText($this->getDescriptionHtml());
    }

    public function setDescriptionHtml(string $html): void
    {
        $this->description = self::sanitizeRichText($html);
    }
}
