<?php
// مثال ۱۷: Data Validation (#134) — با پیام فارسی
// اجرا: php examples/17_validation.php

final class Validator
{
    /** @param array<string, string[]> $rules 'field' => ['required','min:3',...] */
    public function __construct(private array $rules) {}

    private function fails(string $rule, mixed $value, array $data): ?string
    {
        [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);
        return match ($name) {
            'required'  => ($value === null || $value === '' || $value === []) ? 'الزامی است' : null,
            'email'     => (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) ? 'فرمت ایمیل نامعتبر است' : null,
            'min'       => (mb_strlen((string) $value) < (int) $param) ? "باید حداقل {$param} کاراکتر باشد" : null,
            'max'       => (mb_strlen((string) $value) > (int) $param) ? "باید حداکثر {$param} کاراکتر باشد" : null,
            'numeric'   => (!is_numeric($value)) ? 'باید عدد باشد' : null,
            'confirmed' => ($value !== ($data[$param] ?? null)) ? 'با فیلد تکرارش یکسان نیست' : null,
            default     => null,
        };
    }

    public function validate(array $data): array
    {
        $errors = [];
        $clean = [];
        foreach ($this->rules as $field => $rules) {
            $value = $data[$field] ?? null;
            foreach ($rules as $rule) {
                if ($error = $this->fails($rule, $value, $data)) {
                    $errors[$field][] = "«{$field}» {$error}";
                    break;                                  // اولین خطای هر فیلد
                }
            }
            if ($value !== null && !isset($errors[$field])) $clean[$field] = $value;
        }
        if ($errors) {
            throw new InvalidArgumentException(json_encode(
                ['error' => 'اعتبارسنجی ناموفق', 'errors' => $errors],
                JSON_UNESCAPED_UNICODE
            ));
        }
        return $clean;
    }
}

// ---------------- تست ----------------
$rules = [
    'name'     => ['required', 'min:3'],
    'email'    => ['required', 'email'],
    'password' => ['required', 'min:8', 'confirmed:password_confirm'],
];

$ok = ['name' => 'سارا محمدی', 'email' => 'sara@example.com',
       'password' => '12345678', 'password_confirm' => '12345678'];
$bad = ['name' => 'ع', 'email' => 'not-an-email', 'password' => '123', 'password_confirm' => '456'];

try {
    print_r((new Validator($rules))->validate($ok));
} catch (InvalidArgumentException $e) {
    echo "نباید به اینجا برسیم\n";
}
try {
    (new Validator($rules))->validate($bad);
} catch (InvalidArgumentException $e) {
    echo $e->getMessage(), "\n";
}
