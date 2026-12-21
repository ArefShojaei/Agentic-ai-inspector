<?php

// Validator: tiny rule-based validation, returns field-by-field error messages.
// اعتبارسنج: اعتبارسنجی قاعده‌محور کوچک که خطاها را فیلد-به-فیلد برمی‌گرداند.

declare(strict_types=1);

namespace Api\Core;

final class Validator
{
    // Rules: 'required', 'email', 'min:N', 'max:N', 'in:a,b,c' joined with "|"
    // قواعد: «required»، «email»، «min:N»، «max:N»، «in:a,b,c» که با «|» جدا می‌شوند
    // Example: ['email' => 'required|email', 'password' => 'required|min:8']
    // مثال: ['email' => 'required|email', 'password' => 'required|min:8']
    //
    // @return array<string, array<int, string>> empty array = valid
    // آرایه خالی یعنی ورودی معتبر است
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            // Missing fields behave like empty strings
            // فیلدهای غایب مثل رشته خالی رفتار می‌کنند
            $value = isset($data[$field]) && is_scalar($data[$field]) ? (string) $data[$field] : '';

            foreach (explode('|', (string) $ruleString) as $rule) {
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $error = self::apply((string) $field, $value, $name, $arg);
                if ($error !== null) {
                    $errors[$field][] = $error;
                }
            }
        }

        return $errors;
    }

    // Apply one rule to one field; null = no error
    // اعمال یک قاعده روی یک فیلد؛ خالی بودن یعنی بدون خطا
    private static function apply(string $field, string $value, string $rule, ?string $arg): ?string
    {
        // Empty values pass every rule except "required"
        // مقدار خالی از همه قواعد جز «required» رد می‌شود
        return match ($rule) {
            'required' => $value === '' ? "$field is required." : null,
            'email' => $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false
                ? "$field must be a valid email address." : null,
            'min' => $value !== '' && mb_strlen($value) < (int) $arg
                ? "$field must be at least $arg characters." : null,
            'max' => $value !== '' && mb_strlen($value) > (int) $arg
                ? "$field may not be longer than $arg characters." : null,
            'in' => $value !== '' && !in_array($value, explode(',', (string) $arg), true)
                ? "$field must be one of: $arg." : null,
            default => null,
        };
    }
}
