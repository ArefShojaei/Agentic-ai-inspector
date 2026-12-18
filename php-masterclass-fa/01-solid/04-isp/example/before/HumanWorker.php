<?php

declare(strict_types=1);

require_once __DIR__ . '/Worker.php';

/** انسان: همه‌ی بخش‌های قرارداد برایش معنا دارد */
final class HumanWorker implements Worker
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
