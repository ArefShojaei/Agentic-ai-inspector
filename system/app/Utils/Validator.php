<?php

/**
 * اعتبارسنجی (Validation System)
 * -----------------------------------
 * داده‌ی ورودی کاربر را قبل از استفاده بررسی می‌کنیم.
 * قانون طلایی: «هیچ داده‌ی ورودی‌ای قابل اعتماد نیست».
 *
 * استفاده‌ی زنجیره‌ای و خوانا:
 *
 *   $validator = Validator::make($request->body, [
 *       'email'    => 'required|email|unique:users,email',
 *       'password' => 'required|min:8|confirmed',
 *       'username' => 'required|alpha_dash|min:3|max:30',
 *   ]);
 *
 *   if ($validator->fails()) {
 *       throw ValidationException::withErrors($validator->errors());
 *   }
 *   $cleanData = $validator->validated();
 *
 * قوانین پشتیبانی‌شده:
 *   required, email, min:N, max:N, numeric, integer, boolean,
 *   alpha_dash (حروف/عدد/خط تیره), unique:table,column,
 *   exists:table,column, confirmed (مطابقت با password_confirmation),
 *   in:a,b,c, regex:pattern, date, url, phone (فرمت موبایل ایران)
 */

declare(strict_types=1);

namespace App\Utils;

use App\Core\Application;
use App\Core\Exceptions\ValidationException;

final class Validator
{
    public function __construct(
        private readonly array $data,
        private readonly array $rules,
        private array $errors = [],
    ) {
    }

    /** ساخت اعتبارسنج و اجرای فوری */
    public static function make(array $data, array $rules): self
    {
        return (new self($data, $rules))->validate();
    }

    /** اجرای همه‌ی قوانین */
    public function validate(): self
    {
        foreach ($this->rules as $field => $ruleString) {
            $rules = is_array($ruleString) ? $ruleString : explode('|', $ruleString);
            $value = $this->data[$field] ?? null;

            foreach ($rules as $rule) {
                $this->applyRule($field, $value, $rule);
            }
        }

        if ($this->errors !== []) {
            throw ValidationException::withErrors($this->errors);
        }

        return $this;
    }

    private function applyRule(string $field, mixed $value, string $rule): void
    {
        // قانون با پارامتر: min:8 → name=min, params=[8]
        [$name, $params] = str_contains($rule, ':')
            ? [substr($rule, 0, (int) strpos($rule, ':')), explode(',', substr($rule, (int) strpos($rule, ':') + 1))]
            : [$rule, []];

        // اگر required نیست و مقدار خالی است، بقیه‌ی قوانین را رد کن
        if ($name !== 'required' && ($value === null || $value === '')) {
            return;
        }

        $fail = null;

        switch ($name) {
            case 'required':
                if ($value === null || $value === '' || $value === []) {
                    $fail = 'فیلد :field الزامی است.';
                }
                break;

            case 'email':
                if (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                    $fail = 'فرمت :field معتبر نیست.';
                }
                break;

            case 'min':
                $length = is_numeric($value) ? (float) $value : mb_strlen((string) $value);
                if ($length < (float) $params[0]) {
                    $fail = ':field باید حداقل :p0 کاراکتر/عدد باشد.';
                }
                break;

            case 'max':
                $length = is_numeric($value) ? (float) $value : mb_strlen((string) $value);
                if ($length > (float) $params[0]) {
                    $fail = ':field حداکثر می‌تواند :p0 باشد.';
                }
                break;

            case 'numeric':
                if (!is_numeric($value)) {
                    $fail = ':field باید عدد باشد.';
                }
                break;

            case 'integer':
                if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $fail = ':field باید عدد صحیح باشد.';
                }
                break;

            case 'boolean':
                if (!in_array($value, [true, false, 0, 1, '0', '1'], true)) {
                    $fail = ':field باید true یا false باشد.';
                }
                break;

            case 'alpha_dash':
                if (!preg_match('/^[\p{L}\p{Nd}\-_]+$/u', (string) $value)) {
                    $fail = ':field فقط می‌تواند شامل حرف، عدد، خط تیره و زیرخط باشد.';
                }
                break;

            case 'confirmed':
                $confirmation = $this->data[$field . '_confirmation'] ?? null;
                if ($value !== $confirmation) {
                    $fail = 'تأیید :field مطابقت ندارد.';
                }
                break;

            case 'in':
                if (!in_array((string) $value, $params, true)) {
                    $fail = ':field باید یکی از این موارد باشد: ' . implode(', ', $params);
                }
                break;

            case 'regex':
                if (!preg_match($params[0], (string) $value)) {
                    $fail = 'فرمت :field معتبر نیست.';
                }
                break;

            case 'url':
                if (!filter_var((string) $value, FILTER_VALIDATE_URL)) {
                    $fail = ':field باید URL معتبر باشد.';
                }
                break;

            case 'date':
                if (strtotime((string) $value) === false) {
                    $fail = ':field باید تاریخ معتبر باشد.';
                }
                break;

            case 'phone':
                // فرمت شماره موبایل ایران (اختیاری +98 یا 0)
                if (!preg_match('/^(\+98|0)?9\d{9}$/', (string) $value)) {
                    $fail = 'فرمت :field معتبر نیست (مثال: 09121234567).';
                }
                break;

            case 'unique':
                // unique:users,email → در جدول users ستون email نباید تکرار باشد
                [$table, $column] = $params;
                $column = $column ?? $field;
                $db = Application::getInstance()->get('db');
                $exists = $db->table($table)->where($column, $value)->exists();
                if ($exists) {
                    $fail = ':field قبلاً استفاده شده است.';
                }
                break;

            case 'exists':
                [$table, $column] = $params;
                $column = $column ?? $field;
                $db = Application::getInstance()->get('db');
                if (!$db->table($table)->where($column, $value)->exists()) {
                    $fail = ':field انتخاب‌شده معتبر نیست.';
                }
                break;

            default:
                $fail = "قانون ناشناخته [{$name}].";
        }

        if ($fail !== null) {
            // جایگزینی متغیرهای پیام با مقادیر واقعی
            $message = str_replace(
                [':field', ':p0'],
                [$field, $params[0] ?? ''],
                $fail
            );
            $this->errors[$field][] = $message;
        }
    }

    /** آیا خطا وجود دارد؟ */
    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /** لیست خطاها */
    public function errors(): array
    {
        return $this->errors;
    }

    /** فقط داده‌هایی که قانون داشته‌اند (تمیزشده) */
    public function validated(): array
    {
        return Arr::only($this->data, array_keys($this->rules));
    }
}
