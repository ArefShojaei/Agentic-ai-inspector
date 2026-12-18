<?php

declare(strict_types=1);

require_once __DIR__ . '/Workable.php';
require_once __DIR__ . '/Salarable.php';

/**
 * کارمند پاره‌وقت: کار می‌کند و حقوق می‌گیرد؛ اما مرخصیِ استخدامی ندارد.
 * به‌خاطر رابطِ ریز، پیاده‌کردنِ takeVacation اصلاً از او خواسته نمی‌شود.
 */
final class PartTimeEmployee implements Workable, Salarable
{
    public function __construct(
        private readonly string $name,
        private readonly float $hourlyRate,
        private readonly int $monthlyHours,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function performTask(string $task, int $hours): string
    {
        return "{$this->name} (پاره‌وقت) روی «{$task}» {$hours} ساعت کار کرد";
    }

    public function monthlySalary(): float
    {
        return $this->hourlyRate * $this->monthlyHours;
    }
}
