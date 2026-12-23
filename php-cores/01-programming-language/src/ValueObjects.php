<?php

declare(strict_types=1);

namespace Cores\Language;

use Attribute;
use InvalidArgumentException;
use Stringable;

/**
 * Attribute for declaring validation metadata on DTO properties.
 * #[Attribute] — متادیتایی که با Reflection خوانده می‌شود؛
 * در لاراول همین مکانیزم پشت صفات Route/Validate در حال کار است.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class Rule
{
    public function __construct(
        public readonly ?string $pattern = null, // regex
        public readonly ?int $min = null,        // حداقل طول رشته
        public readonly ?int $max = null,        // حداکثر طول رشته
    ) {
    }
}

/**
 * readonly class (PHP 8.2+) — همه‌ی پراپرتی‌ها immutable و
 * فقط یک‌بار در سازنده مقدار می‌گیرند.
 *
 * ValueObject پول: مقدار در «کوچک‌ترین واحد» نگهداری می‌شود
 * تا خطای اعشاری وجود نداشته باشد.
 */
final readonly class Money implements Stringable
{
    public function __construct(
        public int $cents,                                  // مقدار در کوچک‌ترین واحد
        public Currency $currency = Currency::IRR,          // سازنده با Property Promotion
    ) {
        if ($cents < 0) {
            throw new InvalidArgumentException('مقدار Money نمی‌تواند منفی باشد');
        }
    }

    /** Named constructor — سازنده‌ی نام‌دار برای واحد تومان */
    public static function fromToman(int $toman): self
    {
        return new self($toman * 10, Currency::IRR); // ۱ تومان = ۱۰ ریال
    }

    private function assertSameCurrency(self $other): void
    {
        if ($other->currency !== $this->currency) {
            throw new InvalidArgumentException(
                "عدم تطابق ارز: {$this->currency->value} با {$other->currency->value}"
            );
        }
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents + $other->cents, $this->currency);
    }

    public function subtract(self $other): self
    {
        $this->assertSameCurrency($other);

        return new self($this->cents - $other->cents, $this->currency);
    }

    public function multiply(int $factor): self
    {
        return new self($this->cents * $factor, $this->currency);
    }

    public function format(): string
    {
        $base  = intdiv($this->cents, 10 ** $this->currency->decimalPlaces());
        $frac  = $this->cents % (10 ** $this->currency->decimalPlaces());

        return number_format($base, 0, '.', ',')
            . ($frac > 0 ? '.' . $frac : '')
            . ' ' . $this->currency->value;
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
