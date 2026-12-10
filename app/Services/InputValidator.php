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
                $errors[$field] = "{$label} là bắt buộc.";
            }
        }

        if ($errors !== []) {
            throw new ValidationException('Dữ liệu nhập còn thiếu.', $errors);
        }
    }

    public static function positiveNumber(array $input, string $field, string $label): float
    {
        $value = filter_var($input[$field] ?? null, FILTER_VALIDATE_FLOAT);
        if ($value === false || $value < 0) {
            throw new ValidationException("{$label} không hợp lệ.", [
                $field => "{$label} phải là số lớn hơn hoặc bằng 0.",
            ]);
        }

        return (float) $value;
    }
}
