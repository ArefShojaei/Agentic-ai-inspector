<?php

declare(strict_types=1);

// ✅ موجودیت دامنه: یک کارمند با داده‌ی تغییرناپذیر (readonly).
// دیگر هیچ آرایه‌ی ['n' => ..., 'b' => ...] سرگردانی وجود ندارد.
final class Employee
{
    public function __construct(
        public readonly string $name,
        public readonly int $baseSalary,
        public readonly int $overtimeHours,
    ) {
    }
}
