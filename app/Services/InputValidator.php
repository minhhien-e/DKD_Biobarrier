<?php

class InputValidator
{
    /** @param array<string, string> $rules */
    public static function required(array $input, array $rules): void
    {
        $errors = [];
        foreach ($rules as $field => $label) {
            $value = $input[$field] ?? '';
            if (!is_scalar($value) || trim((string) $value) === '') {
                $errors[$field] = Translator::translate('contact.required', ['field' => $label]);
            }
        }

        if ($errors !== []) {
            throw new ValidationException(Translator::translate('contact.invalid'), $errors);
        }
    }

    public static function positiveNumber(array $input, string $field, string $label): float
    {
        $value = filter_var($input[$field] ?? null, FILTER_VALIDATE_FLOAT);
        if ($value === false || $value < 0) {
            throw new ValidationException(Translator::translate('feedback.invalid_field', ['field' => $label]), [
                $field => Translator::translate('feedback.non_negative', ['field' => $label]),
            ]);
        }

        return (float) $value;
    }
}
