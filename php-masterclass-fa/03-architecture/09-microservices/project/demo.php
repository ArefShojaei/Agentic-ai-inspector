<?php

declare(strict_types=1);

/**
 * دموی میکروسرویس — بدون نیاز به چند ترمینال:
 * خودش سرویس‌ها را با proc_open بالا می‌آورد، با HTTP درخواست می‌زند
 * (file_get_contents + stream context) و در پایان — حتی اگر وسط راه خطا شود —
 * در finally همه‌ی پروسه‌ها را می‌بندد (proc_terminate + proc_close ضد زامبی).
 */

require_once __DIR__ . '/src/Http.php';

use Ms\Http\HttpClient;

/** بالاآوردن یک سرویس PHP با وب‌سرور داخلی روی پورت دلخواه */
function start_service(string $serviceFile, int $port, array $env, string $logFile)
{
    // ترفند «exec»: proc_open فرمان را با sh -c اجرا می‌کند؛ بدون exec، شل پدرِ
    // php است و proc_terminate فقط شل را می‌کشد و php -S یتیم می‌شود و به کار
    // دادن ادامه می‌دهد. با exec شل جای خودش را به php می‌دهد (همان PID).
    $command = sprintf(
        'exec %s -S 127.0.0.1:%d %s',
        escapeshellarg(PHP_BINARY),
        $port,
        escapeshellarg($serviceFile),
    );
    $descriptors = [
        0 => ['pipe', 'r'],       // stdin — بلافاصله می‌بندیم
        1 => ['file', $logFile, 'a'],
        2 => ['file', $logFile, 'a'],
    ];
    $process = proc_open($command, $descriptors, $pipes, null, array_merge(getenv(), $env));
    if (!is_resource($process)) {
        throw new RuntimeException("اجرای {$serviceFile} ممکن نشد.");
    }
    fclose($pipes[0]);

    return $process;
}

/** بستن تمیزِ پروسه: SIGTERM، صبر، در صورت لجبازی SIGKILL و در پایان reap (ضد زامبی) */
function stop_service($process): void
{
    if (!is_resource($process)) {
        return;
    }
    proc_terminate($process);
    // فرصت خروجِ خودخواسته‌ی پروسه
    for ($i = 0; $i < 20; $i++) {
        if (!proc_get_status($process)['running']) {
            break;
        }
        usleep(50_000);
    }
    if (proc_get_status($process)['running']) {
        proc_terminate($process, 9); // SIGKILL — دیگر واقعا می‌میرد
    }
    proc_close($process);
}

/** صبر تا سرویس جواب بدهد (راه‌اندازی وب‌سرور چند میلی‌ثانیه طول می‌کشد) */
function wait_until_ready(string $healthUrl, int $attempts = 50): bool
{
    for ($i = 0; $i < $attempts; $i++) {
        if (HttpClient::get($healthUrl, 0.3)['status'] === 200) {
            return true;
        }
        usleep(100_000); // ۰٫۱ ثانیه
    }

    return false;
}

/** چاپ پاسخ HTTP به‌صورت خوانا */
function show_response(string $label, string $method, string $url, array $result): void
{
    $status = $result['status'] === 0 ? 'اتصال ناموفق' : (string) $result['status'];
    echo "→ {$method} {$url}" . PHP_EOL
        . "  ↳ {$label} | وضعیت: {$status}" . PHP_EOL;
    $body = $result['error'] ?? $result['body'];
    echo '  ' . json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL . PHP_EOL;
}

// ════════ آماده‌سازی: پورت‌های تصادفی برای جلوگیری از تداخل + دیتابیس موقت ════════
$basePort = random_int(18000, 18997);
$catalogPort = $basePort;
$orderPort = $basePort + 1;
$gatewayPort = $basePort + 2;

$runDir = sys_get_temp_dir() . '/php-ms-demo-' . getmypid();
if (!is_dir($runDir) && !@mkdir($runDir, 0777, true)) {
    throw new RuntimeException('ساخت پوشه‌ی موقت ممکن نشد.');
}
$catalogStore = $runDir . '/catalog.json';
$orderStore = $runDir . '/orders.json';

$catalogUrl = "http://127.0.0.1:{$catalogPort}";
$orderUrl = "http://127.0.0.1:{$orderPort}";
$gatewayUrl = "http://127.0.0.1:{$gatewayPort}";

// پروسه‌های باز — همه در finally بسته می‌شوند
$processes = ['catalog' => null, 'orders' => null, 'gateway' => null];

try {
    echo '══════════════════════════════════════════════════════' . PHP_EOL;
    echo ' 🌐 میکروسرویس: کاتالوگ + سفارش + گیت‌وی (HTTP واقعی)' . PHP_EOL;
    echo '══════════════════════════════════════════════════════' . PHP_EOL;

    // ════════ پرده‌ی ۱: بالاآوردن سرویس‌ها ════════
    echo PHP_EOL . "── پرده‌ی ۱: بالا آمدن سه پروسه‌ی مستقل " . str_repeat('─', 16) . PHP_EOL;
    $processes['catalog'] = start_service(
        __DIR__ . '/catalog_service.php',
        $catalogPort,
        ['CATALOG_STORE' => $catalogStore],
        $runDir . '/catalog.log',
    );
    $processes['orders'] = start_service(
        __DIR__ . '/order_service.php',
        $orderPort,
        ['CATALOG_URL' => $catalogUrl, 'ORDER_STORE' => $orderStore],
        $runDir . '/orders.log',
    );
    $processes['gateway'] = start_service(
        __DIR__ . '/gateway.php',
        $gatewayPort,
        ['CATALOG_URL' => $catalogUrl, 'ORDERS_URL' => $orderUrl],
        $runDir . '/gateway.log',
    );

    $ready = wait_until_ready($catalogUrl . '/health')
        && wait_until_ready($orderUrl . '/health')
        && wait_until_ready($gatewayUrl . '/health');
    if (!$ready) {
        throw new RuntimeException('یکی از سرویس‌ها در مهلت مقرر بالا نیامد.');
    }
    echo "→ کاتالوگ: {$catalogUrl} | سفارش: {$orderUrl} | گیت‌وی: {$gatewayUrl}" . PHP_EOL;
    show_response('سلام سرویس‌ها (از گیت‌وی)', 'GET', $gatewayUrl . '/health', HttpClient::get($gatewayUrl . '/health'));

    // ════════ پرده‌ی ۲: خواندن کاتالوگ از پشت گیت‌وی ════════
    echo '── پرده‌ی ۲: فهرست کتاب‌ها — کلاینت فقط گیت‌وی را می‌شناسد ' . str_repeat('─', 4) . PHP_EOL;
    show_response('فهرست کتاب‌ها', 'GET', $gatewayUrl . '/catalog/books', HttpClient::get($gatewayUrl . '/catalog/books'));

    // ════════ پرده‌ی ۳: ثبت دو سفارش — سرویس سفارش از روی شبکه با کاتالوگ حرف می‌زند ════════
    echo '── پرده‌ی ۳: ثبت دو سفارش (Orders → Catalog روی HTTP) ' . str_repeat('─', 6) . PHP_EOL;
    $first = HttpClient::post($gatewayUrl . '/orders', ['customer' => 'مهدی', 'quantities' => [1 => 1, 2 => 2]], 5.0);
    show_response('سفارش مهدی', 'POST', '/orders', $first);
    $second = HttpClient::post($gatewayUrl . '/orders', ['customer' => 'سارا', 'quantities' => [3 => 1]], 5.0);
    show_response('سفارش سارا', 'POST', '/orders', $second);
    show_response('همه‌ی سفارش‌ها', 'GET', '/orders', HttpClient::get($gatewayUrl . '/orders'));

    // ════════ پرده‌ی ۴: خاموش‌شدن سرویس کاتالوگ — دردسرِ واقعیِ شبکه ════════
    echo '── پرده‌ی ۴: قطع سرویس کاتالوگ (network failure) ' . str_repeat('─', 12) . PHP_EOL;
    stop_service($processes['catalog']);
    $processes['catalog'] = null;
    usleep(200_000);
    echo '→ سرویس کاتالوگ خاموش شد؛ حالا سفارشِ لیلا:' . PHP_EOL;
    $third = HttpClient::post($gatewayUrl . '/orders', ['customer' => 'لیلا', 'quantities' => [2 => 1]], 8.0);
    show_response('سفارش لیلا', 'POST', '/orders', $third);
    echo '→ سفارش «pending» شد نه گم شد — ولی دقت کنید: کسی نیست خودش retry کند؛' . PHP_EOL
        . '   در دنیای واقعی Saga باید این حالت را مدیریت کند (در README). ' . PHP_EOL;

    // ════════ پرده‌ی ۵: راه‌اندازی دوباره — داده‌ی خصوصی زنده ماند ════════
    echo '── پرده‌ی ۵: کاتالوگ برمی‌گردد (دیتابیس مستقل زنده ماند) ' . str_repeat('─', 8) . PHP_EOL;
    $processes['catalog'] = start_service(
        __DIR__ . '/catalog_service.php',
        $catalogPort,
        ['CATALOG_STORE' => $catalogStore],
        $runDir . '/catalog.log',
    );
    if (!wait_until_ready($catalogUrl . '/health')) {
        throw new RuntimeException('سرویس کاتالوگ بعد از راه‌اندازی دوباره بالا نیامد.');
    }
    // رضا ۳ نسخه از کتاب ۲ می‌خواهد ولی موجودیِ باقی‌مانده فقط ۲ است → ردِ کسب‌وکاری
    $fourth = HttpClient::post($gatewayUrl . '/orders', ['customer' => 'رضا', 'quantities' => [2 => 3]], 8.0);
    show_response('سفارش رضا', 'POST', '/orders', $fourth);
    show_response('کاتالوگ پس از ری‌استارت', 'GET', '/catalog/books', HttpClient::get($gatewayUrl . '/catalog/books'));
    show_response('همه‌ی سفارش‌ها', 'GET', '/orders', HttpClient::get($gatewayUrl . '/orders'));

    echo '✅ نتیجه: موجودی کتاب ۲ از ابتدای دمو ۴ بود؛ مهدی ۲ تا برد (ماند ۲) و ری‌استارت' . PHP_EOL
        . '   سرویسِ صاحبِ دیتا چیزی از بین نبرد. سفارش رضا هم «rejected» شد نه «pending» —' . PHP_EOL
        . '   شکستِ کسب‌وکار (موجودی) با شکستِ شبکه (قطعی کاتالوگ) دو دنیای متفاوت‌اند؛' . PHP_EOL
        . '   میکروسرویس هر دو را صریح و مدیریت‌کردنی جلوی چشم می‌آورد.' . PHP_EOL;
} finally {
    // حتی اگر وسط دمو خطا رخ دهد: همه‌ی پروسه‌ها بسته می‌شوند — بدون پروسه‌ی زامبی
    foreach ($processes as $process) {
        stop_service($process);
    }
    @unlink($catalogStore);
    @unlink($orderStore);
    @rmdir($runDir);
    echo PHP_EOL . '→ همه‌ی سرویس‌ها بسته شدند و فایل‌های موقتی پاک شدند.' . PHP_EOL;
}
