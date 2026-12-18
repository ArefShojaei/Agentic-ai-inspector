<?php

declare(strict_types=1);

// تست تطابق رفتار (Behavior Equivalence Test)
// درس اصلی: «بدون تست، ریفکتور نکن!»
// هر دو نسخه را اجرا می‌کنیم و خروجی‌ها را بایت‌به‌بایت مقایسه می‌کنیم.
// استفاده: php compare.php  (یا: php compare.php before.php after.php)

/**
 * اجرای یک فایل PHP با همان باینری و برگرداندن خروجی
 * @return array{0: string, 1: int} [خروجی، کد خروج]
 */
function runScript(string $file): array
{
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($file) . ' 2>&1';
    exec($cmd, $lines, $code);

    return [implode("\n", $lines) . "\n", $code];
}

$beforeFile = $argv[1] ?? __DIR__ . '/before.php';
$afterFile  = $argv[2] ?? __DIR__ . '/after.php';

[$before, $codeBefore] = runScript($beforeFile);
[$after, $codeAfter]   = runScript($afterFile);

if ($codeBefore !== 0 || $codeAfter !== 0) {
    fwrite(STDERR, "اجرا شکست خورد! before={$codeBefore} after={$codeAfter}\n");
    exit(1);
}

echo "── خروجی نسخه‌ی قبل (" . basename($beforeFile) . ") ──\n";
echo $before;
echo "\n── مقایسه‌ی رفتار ──\n";

if ($before === $after) {
    echo "✔ خروجی هر دو نسخه بایت‌به‌بایت یکسان است.\n";
    echo "نتیجه: رفتار تغییر نکرد ✓ — ریفکتورینگ موفق.\n";
    exit(0);
}

echo "✘ خروجی‌ها متفاوت‌اند! رفتار تغییر کرده و ریفکتورینگ شکست خورده است:\n";
echo "--- نسخه‌ی قبل ---\n" . $before;
echo "--- نسخه‌ی بعد ---\n" . $after;
exit(1);
