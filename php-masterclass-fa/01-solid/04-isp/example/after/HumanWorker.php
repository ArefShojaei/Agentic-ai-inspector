<?php

declare(strict_types=1);

require_once __DIR__ . '/Workable.php';
require_once __DIR__ . '/Salarable.php';
require_once __DIR__ . '/Restable.php';
require_once __DIR__ . '/ContractSignable.php';

/** انسان: همه‌ی نقش‌ها را واقعاً دارد — ترکیبِ رابط‌های ریز */
final class HumanWorker implements Workable, Salarable, Restable, ContractSignable
{
    public function __construct(private readonly string $name)
    {
    }

    public function work(int $hours): string
    {
        return "{$this->name} {$hours} ساعت کد زد";
    }

    public function getSalary(): float
    {
        return 85_000_000.0; // حقوق ماهانه (تومان)
    }

    public function takeVacation(int $days): string
    {
        return "{$this->name} {$days} روز مرخصی رفت";
    }

    public function signContract(string $documentTitle): string
    {
        return "{$this->name} قرارداد «{$documentTitle}» را امضا کرد";
    }
}
