<?php

declare(strict_types=1);

// ✅ محاسبه‌ی اضافه‌کاری — فقط همین. یک کلاس، یک مسئولیت (SRP).
final class OvertimeCalculator
{
    public function __construct(
        private readonly PayrollRules $rules,
    ) {
    }

    // نرخ ساعتی اضافه‌کاری: پایه ÷ ساعات کاری ماه × ضریب
    public function hourlyRate(Employee $employee): float
    {
        return round(
            $employee->baseSalary / $this->rules->monthlyWorkHours
            * $this->rules->overtimeRateMultiplier
        );
    }

    public function amount(Employee $employee): float
    {
        return $this->hourlyRate($employee) * $employee->overtimeHours;
    }
}
