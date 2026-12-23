<?php

declare(strict_types=1);

/**
 * هسته ۲ — Network Tool: اجرای دمو (کاملاً آفلاین با FakeTransport)
 * اجرا:  php demo.php
 */

require __DIR__ . '/src/Transport.php';
require __DIR__ . '/src/Response.php';
require __DIR__ . '/src/CurlTransport.php';
require __DIR__ . '/src/FakeTransport.php';
require __DIR__ . '/src/Httpz.php';

use Cores\Network\FakeTransport;
use Cores\Network\Httpz;

echo '== 1) آماده‌سازی سرور ساختگی (ایده‌ی Http::fake) ==' . PHP_EOL;

$fake = new FakeTransport();
$fake->stub('GET',  'https://api.example.ir/v1/users/*', 200, [
    'id' => 7, 'name' => 'Sara Ahmadi', 'plan' => 'pro',
]);
$fake->stub('POST', 'https://api.example.ir/v1/orders', 201, [
    'order_id' => 1001, 'status' => 'created', 'total' => 490000,
]);
$fake->stub('GET',  'https://api.example.ir/v1/health', 503, ['state' => 'down']);

echo '== 2) کلاینت فلوئنت: با توکن و تایم‌اوت ==' . PHP_EOL . PHP_EOL;

$api = Httpz::make($fake)->withToken('jwt-token-xyz')->timeout(5);

// GET با query string
$user = $api->get('https://api.example.ir/v1/users/7', ['expand' => 'profile']);
printf(
    "GET users/7 -> %d | name=%s | Authorization ارسال‌شده؟ %s%s",
    $user->status(),
    $user->json()['name'],
    $fake->assertSent('GET', '/v1/users/*') ? 'بله' : 'نه',
    PHP_EOL
);

// POST با retry روی خطاهای ۵xx
$order = $api->retry(3, 100)->post('https://api.example.ir/v1/orders', [
    'items' => [['sku' => 'kb-01', 'qty' => 2]],
    'toman' => 490000,
]);
printf('POST orders -> %d | order_id=%d%s', $order->status(), $order->json()['order_id'], PHP_EOL);

// سرویسِ خراب → بدون throwing() فقط Response برمی‌گردد
$health = $api->retry(2, 50)->get('https://api.example.ir/v1/health');
printf('GET health -> %d (ok؟ %s)%s', $health->status(), $health->ok() ? 'بله' : 'نه', PHP_EOL);

echo PHP_EOL . '== 3) شمارش تلاش‌های واقعی برای سرویس خراب با retry(2) ==' . PHP_EOL;
$tries = array_values(array_filter(
    $fake->sentRequests(),
    fn (array $r): bool => str_contains($r['url'], 'health')
));
printf('تعداد فراخوانی health: %d (۱ اصلی + ۲ تلاش مجدد)%s', count($tries), PHP_EOL);

echo PHP_EOL . '== 4) حالت واقعی (کامنت‌شده — با اینترنت باز کن) ==' . PHP_EOL;
echo <<<'TXT'
// $api = Httpz::make()->timeout(10)->throwing();
// $res = $api->get('https://api.github.com/repos/laravel/framework');
// echo $res->json()['description'];
TXT;
echo PHP_EOL;
