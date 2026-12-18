<?php

declare(strict_types=1);

// تست تطابق رفتار (Behavior Equivalence Test)
// درس اصلی بخش: «بدون تست، ریفکتور نکن!»
// این اسکریپت هر دو نسخه را اجرا می‌کند و خروجی‌ها را با هم مقایسه می‌کند.
// اگر یک کاراکتر هم فرق کند، یعنی ریفکتورینگ رفتار را تغییر داده و شکست خورده است.

function runScript(string $file): string
{
    // PHP_BINARY همان باینری‌ای است که این اسکریپت را اجرا کرده
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($file) . ' 2>&1';
    exec($cmd, $lines, $code);
    if ($code !== 0) {
        fwrite(STDERR, "اجرای {$file} با کد خروج {$code} شکست خورد!\n");
        exit(1);
    }

    return implode("\n", $lines) . "\n";
}

$before = runScript(__DIR__ . '/smelly-code.php');
$after  = runScript(__DIR__ . '/refactored-code.php');

echo "── خروجی نسخه‌ی بد (smelly-code.php) ──\n";
echo $before;
echo "\n── مقایسه‌ی رفتار ──\n";

if ($before === $after) {
    echo "✔ خروجی هر دو نسخه بایت‌به‌بایت یکسان است.\n";
    echo "نتیجه: رفتار تغییر نکرد ✓ — ریفکتورینگ موفق.\n";
    exit(0);
}

echo "✘ خروجی‌ها متفاوت‌اند! رفتار تغییر کرده و ریفکتورینگ شکست خورده است:\n";
echo "--- نسخه‌ی بد ---\n" . $before;
echo "--- نسخه‌ی ریفکتورشده ---\n" . $after;
exit(1);
