<?php

declare(strict_types=1);

// ✅ نمایش، جدا از محاسبه: این کلاس هیچ فرمولی نمی‌داند، فقط «قالب» است.
// اگر فردا خروجی JSON یا HTML خواستید، همین مرز است که اجازه‌اش می‌دهد.
final class PayrollReporter
{
    private const LINE = '================================================================';

    /** @param Payslip[] $payslips */
    public function renderAll(array $payslips): string
    {
        $lines = ['تسویه‌حساب حقوق ماهانه', self::LINE];
        foreach ($payslips as $payslip) {
            $lines[] = $this->render($payslip);
        }
        $lines[] = self::LINE;
        $lines[] = 'جمع خالص قابل پرداخت: ' . $this->format($this->totalNet($payslips)) . ' تومان';
        return implode(PHP_EOL, $lines);
    }

    public function render(Payslip $payslip): string
    {
        $e = $payslip->employee;
        return sprintf(
            "%s\n  پایه: %s | اضافه‌کاری (%d ساعت × %s): %s\n  ناخالص: %s | بیمه: %s | مالیات: %s\n  خالص قابل پرداخت: %s تومان",
            $e->name,
            $this->format($e->baseSalary),
            $e->overtimeHours,
            $this->format($payslip->hourlyRate),
            $this->format($payslip->overtimeAmount),
            $this->format($payslip->grossAmount),
            $this->format($payslip->insurance),
            $this->format($payslip->tax),
            $this->format($payslip->netAmount),
        );
    }

    /** @param Payslip[] $payslips */
    public function totalNet(array $payslips): float
    {
        return array_sum(array_map(fn (Payslip $p): float => $p->netAmount, $payslips));
    }

    private function format(float $amount): string
    {
        return number_format($amount, 2, '.', ',');
    }
}
