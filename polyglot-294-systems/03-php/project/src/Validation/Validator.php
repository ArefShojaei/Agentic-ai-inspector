<?php

declare(strict_types=1);

namespace Mini\Validation;

use Mini\Core\ValidationError;

/**
 * Data Validation (#134) — ruleهای رشته‌ای با پیام فارسی
 * سبک فایل زمینه:  $v->validate($data) یا throw ValidationError
 */
final class Validator
{
    /** @param array<string, string[]> $rules */
    public function __construct(private readonly array $rules) {}

    private function fails(string $rule, mixed $value, array $data): ?string
    {
        [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
        $msg = match ($name) {
            'required'  => ($value === null || $value === '' || $value === []) ? 'الزامی است' : null,
            'email'     => (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) ? 'فرمت ایمیل نامعتبر است' : null,
            'min'       => (mb_strlen((string) $value) < (int) $param) ? "باید حداقل {$param} کاراکتر باشد" : null,
            'max'       => (mb_strlen((string) $value) > (int) $param) ? "باید حداکثر {$param} کاراکتر باشد" : null,
            'numeric'   => (!is_numeric($value)) ? 'باید عدد باشد' : null,
            'confirmed' => ($value !== ($data[$param] ?? null)) ? 'با فیلد تکرارش یکسان نیست' : null,
            'slug'      => (!preg_match('/^[a-z0-9\x{0600}-\x{06FF}]+(?:-[a-z0-9\x{0600}-\x{06FF}]+)*$/u', (string) $value))
                            ? 'قالب slug نامعتبر است' : null,
            default     => null,
        };
        return $msg;
    }

    /** داده‌ی تمیز برمی‌گرداند یا ValidationError می‌اندازد (status 422) */
    public function validate(array $data): array
    {
        $errors = [];
        $clean = [];
        foreach ($this->rules as $field => $rules) {
            $value = $data[$field] ?? null;
            foreach ($rules as $rule) {
                if ($error = $this->fails($rule, $value, $data)) {
                    $errors[$field][] = "«{$field}» {$error}";
                    break;
                }
            }
            if ($value !== null && !isset($errors[$field])) {
                $clean[$field] = $value;
            }
        }
        if ($errors !== []) {
            throw new ValidationError($errors);
        }
        return $clean;
    }
}
