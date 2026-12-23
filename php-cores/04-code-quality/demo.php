<?php

declare(strict_types=1);

/**
 * هسته ۴ — Code Quality: اجرای دمو
 * اجرا:  php demo.php
 */

require __DIR__ . '/src/Violation.php';
require __DIR__ . '/src/QualityChecker.php';

use Cores\Quality\QualityChecker;
use Cores\Quality\Severity;
use Cores\Quality\Violation;

echo '== QCheck — لینتر کیفیت کد (سبک PHP_CodeSniffer / Pint) ==' . PHP_EOL . PHP_EOL;

$checker = new QualityChecker();
$code    = (string) file_get_contents(__DIR__ . '/examples/messy.php');

$violations = $checker->check($code);

printf('فایل: examples/messy.php | یافته‌ها: %d%s%s', count($violations), PHP_EOL, PHP_EOL);

foreach ($violations as $violation) {
    echo '  ' . $violation->format() . PHP_EOL;
}

echo PHP_EOL . '== جمع‌بندی شدت‌ها ==' . PHP_EOL;
$bySeverity = array_count_values(
    array_map(fn (Violation $v) => $v->severity->name, $violations),
);

foreach ([Severity::Error, Severity::Warning, Severity::Info] as $severity) {
    printf("  %-8s: %d%s", $severity->name, $bySeverity[$severity->name] ?? 0, PHP_EOL);
}

echo PHP_EOL . 'نتیجهٔ CI: ' . ($checker->passes($violations) ? 'PASS' : 'FAIL (Error وجود دارد)') . PHP_EOL;

echo PHP_EOL . '== مقایسه: همین فایل بعد از اصلاح ==' . PHP_EOL . PHP_EOL;

$clean = <<<'PHP'
<?php

declare(strict_types=1);

function calculateTotalPrice(array $items): int
{
    $total = 0;

    foreach ($items as $item) {
        $total += $item['price'] * $item['qty'];
    }

    return $total;
}
PHP;

$violationsClean = $checker->check($clean);
printf('یافته‌ها بعد از اصلاح: %d → CI: %s%s', count($violationsClean), $checker->passes($violationsClean) ? 'PASS' : 'FAIL', PHP_EOL);
