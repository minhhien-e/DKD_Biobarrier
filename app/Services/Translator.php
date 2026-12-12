<?php

final class Translator
{
    private static self $shared;
    private array $messages = [];

    public static function configure(self $translator): void
    {
        self::$shared = $translator;
    }

    public static function translate(string $key, array $parameters = [], ?string $code = null): string
    {
        return self::$shared->get($key, $parameters, $code);
    }

    public function get(string $key, array $parameters = [], ?string $code = null): string
    {
        $segments = explode('.', $key);
        $group = array_shift($segments);
        if ($segments === [] || !preg_match('/^[a-z][a-z0-9_]*$/D', $group)) {
            return $key;
        }

        $code ??= RequestLanguage::current();
        $message = $this->find($this->load($code, $group), $segments)
            ?? $this->find($this->load(RequestLanguage::DEFAULT, $group), $segments);
        if ($message === null) {
            return $key;
        }

        $values = [];
        foreach ($parameters as $name => $value) {
            $values['{' . $name . '}'] = (string) $value;
        }

        return strtr($message, $values);
    }

    private function find(array $messages, array $segments): ?string
    {
        $value = $messages;
        foreach ($segments as $segment) {
            $value = is_array($value) ? ($value[$segment] ?? null) : null;
        }

        return is_string($value) ? $value : null;
    }

    private function load(string $code, string $group): array
    {
        if (!preg_match('/^[a-z]{2,3}(?:-[a-z0-9]{2,8})*$/D', $code)) {
            return [];
        }

        if (!isset($this->messages[$code][$group])) {
            $file = ROOT_PATH . "/resources/lang/{$code}/{$group}.php";
            try {
                $messages = is_file($file) ? require $file : [];
            } catch (ParseError $exception) {
                error_log($exception->getMessage());
                $messages = [];
            }
            $this->messages[$code][$group] = is_array($messages) ? $messages : [];
        }

        return $this->messages[$code][$group];
    }
}
