<?php

declare(strict_types=1);

require_once __DIR__ . '/Workable.php';
require_once __DIR__ . '/Salarable.php';
require_once __DIR__ . '/Restable.php';

/**
 * کارمند تمام‌وقت: کار می‌کند، حقوق می‌گیرد و مرخصی دارد — هر سه نقش واقعی‌اند.
 */
final class FullTimeEmployee implements Workable, Salarable, Restable
{
    private int $usedVacationDays = 0;

    public function __construct(
        private readonly string $name,
        private readonly float $salary,
        private readonly int $vacationQuota = 20,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function performTask(string $task, int $hours): string
    {
        return "{$this->name} روی «{$task}» {$hours} ساعت کار کرد";
    }

    public function monthlySalary(): float
    {
        return $this->salary;
    }

    public function requestVacation(int $days): string
    {
        if ($days < 1 || $days > $this->remainingVacationDays()) {
            return "درخواست مرخصی {$this->name} رد شد (سقف باقی‌مانده: {$this->remainingVacationDays()} روز)";
        }

        $this->usedVacationDays += $days;

        return "{$this->name} {$days} روز مرخصی تایید شد (باقی‌مانده: {$this->remainingVacationDays()})";
    }

    public function remainingVacationDays(): int
    {
        return $this->vacationQuota - $this->usedVacationDays;
    }
}
