<?php

declare(strict_types=1);

require_once __DIR__ . '/Workable.php';
require_once __DIR__ . '/Salarable.php';
require_once __DIR__ . '/Restable.php';
require_once __DIR__ . '/Volunteer.php';

/**
 * سرویس گزارش منابع انسانی — هر گزارش فقط با رابطِ خودش کار می‌کند.
 * این همان جایی است که ISP به DIP وصل می‌شود: وابستگی‌های ریز و دقیق.
 */
final class HRReportService
{
    /** گزارش کاری روز: فقط با «کارکنان» (انسان، داوطلب یا ربات فرقی نمی‌کند) */
    public function workLog(string $day, Workable ...$staff): void
    {
        echo "گزارش کاری {$day}:" . PHP_EOL;
        foreach ($staff as $member) {
            echo '  ' . $member->performTask('پروژه‌ی جاری', 8) . PHP_EOL;
        }
    }

    /** فیش حقوقی: فقط با مستحقان حقوق — ربات و داوطلب اصلاً وارد نمی‌شوند */
    public function payrollReport(Salarable ...$staff): float
    {
        $total = 0.0;
        echo 'فیش حقوقی ماهانه:' . PHP_EOL;
        foreach ($staff as $member) {
            $total += $member->monthlySalary();
        }
        echo sprintf('  جمع حقوق سازمان: %s تومان', number_format($total)) . PHP_EOL;

        return $total;
    }

    /** وضعیت مرخصی: فقط با اهل مرخصی */
    public function vacationReport(Restable ...$staff): void
    {
        echo 'وضعیت مرخصی‌ها:' . PHP_EOL;
        foreach ($staff as $member) {
            echo '  ' . $member->requestVacation(3) . PHP_EOL;
        }
    }

    /** گزارش داوطلبان: فقط با داوطلب‌ها */
    public function volunteerReport(Volunteer ...$staff): void
    {
        echo 'گزارش داوطلبان:' . PHP_EOL;
        foreach ($staff as $member) {
            echo '  ' . $member->recordVolunteerHours(4) . PHP_EOL;
        }
    }
}
