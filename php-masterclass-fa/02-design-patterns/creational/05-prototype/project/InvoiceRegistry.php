<?php

declare(strict_types=1);

require_once __DIR__ . '/InvoiceTemplate.php';

/**
 * ثبت‌کننده‌ی نمونه‌های اولیه (Prototype Registry)
 * قالب‌های آماده اینجا نگه داشته می‌شوند و مشتری با یک نام، نسخه‌ی کلون‌شده می‌گیرد.
 */
final class InvoiceRegistry
{
    /** @var array<string, InvoiceTemplate> */
    private array $prototypes = [];

    public function register(string $name, InvoiceTemplate $prototype): void
    {
        $this->prototypes[$name] = $prototype;
    }

    /** هر بار یک «کپی» برمی‌گرداند؛ قالب اصلی دست‌نخورده می‌ماند */
    public function get(string $name): InvoiceTemplate
    {
        if (!isset($this->prototypes[$name])) {
            throw new InvalidArgumentException("قالبی با نام «{$name}» ثبت نشده است");
        }

        return clone $this->prototypes[$name];
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_keys($this->prototypes);
    }
}
