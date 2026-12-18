<?php

declare(strict_types=1);

// runner.php — تست تطابق رفتار پروژه‌ی پایانی
// هر دو نسخه (بد و ریفکتورشده) را با همان سناریوی ثابت اجرا می‌کند
// و خروجی‌ها را بایت‌به‌بایت مقایسه می‌کند.
// درس: بدون این تست، تمام ۸ گام ریفکتورِ ما فقط «امید» بود، نه «گارانتی».

/**
 * @return array{0: string, 1: int} [خروجی، کد خروج]
 */
function runScript(string $file): array
{
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($file) . ' 2>&1';
    exec($cmd, $lines, $code);

    return [implode("\n", $lines) . "\n", $code];
}

[$before, $codeBefore] = runScript(__DIR__ . '/before/main.php');
[$after, $codeAfter]   = runScript(__DIR__ . '/after/main.php');

if ($codeBefore !== 0 || $codeAfter !== 0) {
    fwrite(STDERR, "اجرا شکست خورد! before={$codeBefore} after={$codeAfter}\n");
    exit(1);
}

echo "── خروجی نسخه‌ی بد (before/main.php) ──\n";
echo $before;
echo "\n── مقایسه‌ی رفتار با نسخه‌ی ریفکتورشده (after/main.php) ──\n";

if ($before === $after) {
    echo "✔ خروجی هر دو نسخه بایت‌به‌بایت یکسان است.\n";
    echo "نتیجه: رفتار تغییر نکرد ✓ — ریفکتورینگ موفق.\n";
    exit(0);
}

echo "✘ خروجی‌ها متفاوت‌اند! رفتار تغییر کرده و ریفکتورینگ شکست خورده است:\n";
echo "--- نسخه‌ی بد ---\n" . $before;
echo "--- نسخه‌ی ریفکتورشده ---\n" . $after;
exit(1);
