<?php

declare(strict_types=1);

/**
 * هسته ۵ — Code Scanner: اجرای دمو
 * اجرا:  php demo.php
 */

require __DIR__ . '/src/Finding.php';
require __DIR__ . '/src/TokenScanner.php';

use Cores\Scanner\Finding;
use Cores\Scanner\Severity;
use Cores\Scanner\TokenScanner;

echo '== TokenScanner — تحلیل ایستای ساختاری با tokenizer ==' . PHP_EOL . PHP_EOL;

$scanner = new TokenScanner();
$code    = (string) file_get_contents(__DIR__ . '/examples/target.php');

$findings = $scanner->scan($code);

printf('فایل: examples/target.php | یافته‌ها: %d%s%s', count($findings), PHP_EOL, PHP_EOL);

foreach ($findings as $finding) {
    echo '  ' . $finding->format() . PHP_EOL;
}

echo PHP_EOL . '== چرا این یافته‌ها معتبرند ولی eval داخل کامنت نه؟ ==' . PHP_EOL;
echo '  کامنت به‌صورت T_COMMENT tokenize می‌شود؛ «eval» داخل آن هرگز به T_STRING';
echo PHP_EOL . '  تبدیل نمی‌شود — tokenizer واقعی PHP همان چیزی است که PHPStan/Psalm';
echo PHP_EOL . '  را از regex های ساده جدا می‌کند.';
echo PHP_EOL;

echo PHP_EOL . '== جمع‌بندی بر اساس شدت ==' . PHP_EOL;
$bySeverity = array_count_values(array_map(fn (Finding $f) => $f->severity->name, $findings));

foreach ([Severity::Critical, Severity::Warning, Severity::Info] as $severity) {
    printf("  %-8s: %d%s", $severity->name, $bySeverity[$severity->name] ?? 0, PHP_EOL);
}
