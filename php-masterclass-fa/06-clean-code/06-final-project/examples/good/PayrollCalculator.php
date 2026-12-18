<?php

declare(strict_types=1);

// ✅ هماهنگ‌کننده‌ی محاسبه: ترتیبِ «اضافه‌کاری → ناخالص → بیمه → مالیات → خالص»
// فقط این‌جاست؛ خودش هیچ فرمولی نمی‌داند (برعکسِ runall در نسخه‌ی بد).
final class PayrollCalculator
{
    public function __construct(
        private readonly PayrollRules $rules,
        private readonly OvertimeCalculator $overtimeCalculator,
        private readonly InsuranceCalculator $insuranceCalculator,
        private readonly TaxCalculator $taxCalculator,
    ) {
    }

    // گارد-کلاز: داده‌ی ورودی نامعتبر همان‌جا رد می‌شود، نه با شمارنده‌ی $bad++ و continue
    public function calculate(Employee $employee): Payslip
    {
        if ($employee->baseSalary <= 0) {
            throw new InvalidArgumentException(
                "حق پایه‌ی «{$employee->name}» باید مثبت باشد؛ {$employee->baseSalary} دریافت شد."
            );
        }

        $overtimeAmount = $this->overtimeCalculator->amount($employee);
        $grossAmount = $overtimeAmount + $this->rules->totalAllowances();
        $insurance = $this->insuranceCalculator->contribution(
            $employee->baseSalary + $overtimeAmount
        );
        $tax = $this->taxCalculator->taxOn($grossAmount);

        return new Payslip(
            $employee,
            $this->overtimeCalculator->hourlyRate($employee),
            $overtimeAmount,
            $grossAmount,
            $insurance,
            $tax,
            $grossAmount - $insurance - $tax,
        );
    }

    /** @param Employee[] $employees @return Payslip[] */
    public function calculateAll(array $employees): array
    {
        return array_map(fn (Employee $employee): Payslip => $this->calculate($employee), $employees);
    }

    /** @param Payslip[] $payslips @throws EmployeeNotFoundException */
    public function payslipFor(array $payslips, string $employeeName): Payslip
    {
        foreach ($payslips as $payslip) {
            if ($payslip->employee->name === $employeeName) {
                return $payslip;
            }
        }
        throw EmployeeNotFoundException::withName($employeeName);
    }
}
