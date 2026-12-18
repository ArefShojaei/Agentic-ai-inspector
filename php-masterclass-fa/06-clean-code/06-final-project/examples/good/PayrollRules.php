<?php

declare(strict_types=1);

// ✅ همه‌ی قواعد مالیاتی و حکم‌رانی حقوق در یک جای نام‌دار — نه magic number پخش‌شده.
// تغییرِ «نرخ بیمه امسال چقدر شد؟» فقط این‌جا را دست می‌زند.
final class PayrollRules
{
    public function __construct(
        public readonly int $monthlyWorkHours = 176,
        public readonly float $overtimeRateMultiplier = 1.4,
        public readonly int $foodAllowance = 3_000_000,
        public readonly int $housingAllowance = 4_500_000,
        public readonly float $insuranceRate = 0.07,
        public readonly int $insuranceCeiling = 3_500_000,
        public readonly int $taxFirstThreshold = 24_000_000,
        public readonly int $taxSecondThreshold = 40_000_000,
        public readonly float $taxFirstRate = 0.10,
        public readonly float $taxSecondRate = 0.15,
    ) {
    }

    // ✅ جمع حق خواروبار و مسکن — قراردادِ ناشناسِ «۳۰۰۰۰۰۰ + ۴۵۰۰۰۰» حالا اسم دارد
    public function totalAllowances(): int
    {
        return $this->foodAllowance + $this->housingAllowance;
    }
}
