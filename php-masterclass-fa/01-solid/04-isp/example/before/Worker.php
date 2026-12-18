<?php

declare(strict_types=1);

/**
 * اینترفیس «جامع» کارمند — نقض ISP:
 * هر مصرف‌کننده‌ای، کلِ اینترفیس را می‌خواهد؛ حتی اگر فقط یک متد لازم داشته باشد.
 */
interface Worker
{
    public function work(int $hours): string;

    public function getSalary(): float;

    public function takeVacation(int $days): string;

    public function signContract(string $documentTitle): string;
}
