<?php

declare(strict_types=1);

// ✅ فیش حقوق: خروجیِ تغییرناپذیرِ محاسبه — همه‌ی اجزا به‌همراه خالص.
// به‌جای «پارامتر خروجی &$out2»، یک شیءی است که همه‌چیز را صادقانه حمل می‌کند.
final class Payslip
{
    public function __construct(
        public readonly Employee $employee,
        public readonly float $hourlyRate,
        public readonly float $overtimeAmount,
        public readonly float $grossAmount,
        public readonly float $insurance,
        public readonly float $tax,
        public readonly float $netAmount,
    ) {
    }
}
