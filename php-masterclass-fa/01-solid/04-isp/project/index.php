<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: سیستم منابع انسانی (مستقر بر ISP)
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/src/Workable.php';
require_once __DIR__ . '/src/Salarable.php';
require_once __DIR__ . '/src/Restable.php';
require_once __DIR__ . '/src/Volunteer.php';
require_once __DIR__ . '/src/FullTimeEmployee.php';
require_once __DIR__ . '/src/PartTimeEmployee.php';
require_once __DIR__ . '/src/VolunteerMember.php';
require_once __DIR__ . '/src/OfficeRobot.php';
require_once __DIR__ . '/src/HRReportService.php';

echo str_repeat('=', 58) . PHP_EOL;
echo '  سیستم منابع انسانی — پروژه‌ی اصل تفکیک رابط' . PHP_EOL;
echo str_repeat('=', 58) . PHP_EOL . PHP_EOL;

// --- اعضای سازمان: هرکس فقط نقش‌های واقعی خودش را پیاده کرده ---
$fullTimers = [
    new FullTimeEmployee('سارا', salary: 92_000_000.0),
    new FullTimeEmployee('امیر', salary: 105_000_000.0),
];

$partTimer = new PartTimeEmployee('نگار', hourlyRate: 320_000.0, monthlyHours: 60);
$volunteer = new VolunteerMember('بهنام');
$robot = new OfficeRobot('ROB-7');

$hr = new HRReportService();

// --- گزارش کاری: همه‌ی «کارکنان» چه انسان چه داوطلب چه ربات ---
$hr->workLog('شنبه', ...[...$fullTimers, $partTimer, $volunteer, $robot]);

// --- فیش حقوقی: فقط Salarable ها ---
echo PHP_EOL;
$hr->payrollReport(...[...$fullTimers, $partTimer]);

// --- مرخصی: فقط Restable ها ---
echo PHP_EOL;
$hr->vacationReport(...$fullTimers);

// --- داوطلبان: فقط Volunteer ها ---
echo PHP_EOL;
$hr->volunteerReport($volunteer);
echo '  ' . $volunteer->appreciationCertificate() . PHP_EOL;

// --- تست دستی ۱: داوطلبِ خواهانِ مرخصی! ---
echo PHP_EOL . str_repeat('-', 58) . PHP_EOL;
echo 'تست دستی ۱: داوطلب می‌خواهد مرخصی بگیرد؟' . PHP_EOL;
echo str_repeat('-', 58) . PHP_EOL;

$hasVacation = method_exists($volunteer, 'requestVacation');
echo $hasVacation
    ? '✘ طراحِ سیستم جایی اشتباه کرده!'
    : '✔ اصلاً چنین متدی وجود ندارد: VolunteerMember از اول Restable نبود؛' . PHP_EOL
        . '   پس «رباتِ مرخصی‌گیر» مبحث example اینجا در سطح نوع غیرممکن شده است.' . PHP_EOL;

// --- تست دستی ۲: مرزِ گزارش مرخصی، TypeError می‌دهد نه خطای منطق ---
echo PHP_EOL . str_repeat('-', 58) . PHP_EOL;
echo 'تست دستی ۲: اگر ربات را به گزارش مرخصی بدهیم؟' . PHP_EOL;
echo str_repeat('-', 58) . PHP_EOL;

try {
    /** @phpstan-ignore-next-line عمداً نوع اشتباه می‌دهیم تا مرز تست شود */
    $hr->vacationReport($robot);
    echo '✘ نباید به اینجا می‌رسید!' . PHP_EOL;
} catch (TypeError $e) {
    echo '✔ در همان مرز رد شد: ' . PHP_EOL;
    echo '  ' . substr($e->getMessage(), 0, 100) . '...' . PHP_EOL;
}

echo PHP_EOL . str_repeat('=', 58) . PHP_EOL;
echo 'پایان — چهار رابطِ ریز، چهار واحد سازمانیِ مستقل و بی‌دردسر.' . PHP_EOL;
