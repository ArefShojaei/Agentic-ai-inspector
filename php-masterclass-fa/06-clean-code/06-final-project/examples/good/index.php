<?php

declare(strict_types=1);

// ✅ نقطه‌ی ورود نسخه‌ی تمیز: ساخت اشیا، تزریق وابستگی‌ها، اجرا.
// بارگذاری کلاس‌ها با spl_autoload_register — بدون require_once های زنجیره‌ای.

spl_autoload_register(static function (string $className): void {
    require __DIR__ . '/' . $className . '.php';
});

// داده‌ی پرسنل — همان چهار کارمندِ نسخه‌ی بد، برای مقایسه‌ی خروجی
$employees = [
    new Employee('علی رضایی', 25_000_000, 12),
    new Employee('مریم احمدی', 32_000_000, 8),
    new Employee('حسین کریمی', 18_000_000, 20),
    new Employee('زهرا موسوی', 45_000_000, 0),
];

// تزریق صریح: قواعد یک‌جا، هر محاسبه‌گر فقط با ابزار خودش
$rules = new PayrollRules();
$calculator = new PayrollCalculator(
    $rules,
    new OvertimeCalculator($rules),
    new InsuranceCalculator($rules),
    new TaxCalculator($rules),
);
$reporter = new PayrollReporter();

// محاسبه و گزارش — دو کارِ جدا
$payslips = $calculator->calculateAll($employees);
echo $reporter->renderAll($payslips) . PHP_EOL;

// جستجوی فیش با نام: پیدا شدن مسیر عادی است…
echo PHP_EOL . 'سناریوی ۱ — استعلام فیش تک‌نفره:' . PHP_EOL;
$found = $calculator->payslipFor($payslips, 'علی رضایی');
echo '  فیش «' . $found->employee->name . '» پیدا شد؛ خالص: ' . $found->netAmount . ' تومان' . PHP_EOL;

// …و «نیست» هم نتیجه‌ای معلوم است، نه return null خاموش
echo 'سناریوی ۲ — استعلام کارمندِ ناموجود:' . PHP_EOL;
try {
    $calculator->payslipFor($payslips, 'رضا محمدی');
} catch (EmployeeNotFoundException $e) {
    echo '  [استثنا] ' . $e->getMessage() . PHP_EOL;
}
