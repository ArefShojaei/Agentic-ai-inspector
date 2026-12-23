<?php

declare(strict_types=1);

namespace Cores\Language;

use InvalidArgumentException;
use ReflectionProperty;

/**
 * DTO با Property Promotion + تایید اعتبار مبتنی بر Attribute
 *
 * ساختار را «قرارداد داده» می‌کند: بین لایه‌ها فقط
 * آبجکت تایپ‌دار رد و بدل می‌شود، نه آرایه‌ی شبح‌گونه.
 */
final class CreateUserDto
{
    public function __construct(
        #[Rule(pattern: '/^[a-z0-9_-]+$/', min: 3, max: 20)]
        public readonly string $username,

        #[Rule(pattern: '/^[\w\.\-]+@[\w\-]+\.[a-z]{2,}$/i', min: 5, max: 254)]
        public readonly string $email,

        #[Rule(min: 10, max: 72)]
        public readonly string $password,

        public readonly Role $role = Role::Customer,

        public readonly ?Money $balance = null,
    ) {
    }

    /**
     * Named constructor — ساخت از آرایه‌ی خام (payload ورودی API)
     */
    public static function fromArray(array $data): self
    {
        return new self(
            username: (string) ($data['username'] ?? ''),
            email:    (string) ($data['email'] ?? ''),
            password: (string) ($data['password'] ?? ''),
            role:     Role::from($data['role'] ?? 'customer') // throw می‌کند اگر نامعتبر باشد
        );
    }
}

/**
 * Validator که #[Rule] ها را با ReflectionProperty می‌خواند و اعمال می‌کند.
 * (ایده‌ی همان Validation سیستم صفات لاراول)
 */
final class AttributeValidator
{
    /**
     * @return string[] لیست خطاهای خالی = معتبر
     */
    public static function validate(object $dto): array
    {
        $errors = [];

        foreach ((new \ReflectionClass($dto))->getProperties() as $property) {
            $rule = $property->getAttributes(Rule::class)[0] ?? null;
            if ($rule === null) {
                continue; // پراپرتی بدون قاعده
            }

            /** @var Rule $ruleObj */
            $ruleObj = $rule->newInstance();
            $value   = $property->getValue($dto);
            $name    = $property->getName();

            if (!is_string($value)) {
                continue; // قواعد فعلاً فقط برای رشته‌ها
            }

            $length = mb_strlen($value);

            if ($ruleObj->min !== null && $length < $ruleObj->min) {
                $errors[] = "فیلد {$name} باید حداقل {$ruleObj->min} کاراکتر باشد";
            }

            if ($ruleObj->max !== null && $length > $ruleObj->max) {
                $errors[] = "فیلد {$name} باید حداکثر {$ruleObj->max} کاراکتر باشد";
            }

            if ($ruleObj->pattern !== null && !preg_match($ruleObj->pattern, $value)) {
                $errors[] = "قالب فیلد {$name} معتبر نیست";
            }
        }

        return $errors;
    }

    /**
     * @throws InvalidArgumentException
     */
    public static function validateOrFail(object $dto): void
    {
        $errors = self::validate($dto);

        if ($errors !== []) {
            throw new InvalidArgumentException(implode(PHP_EOL, $errors));
        }
    }
}
