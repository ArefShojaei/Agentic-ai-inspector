<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: درگاه‌های پرداخت (زرین‌پال، پرداخت امن، درگاه نقدی)
 * نسخه‌ی «قبل» LSP را نقض می‌کند؛ نسخه‌ی «بعد» با بازطراحی قرارداد اصلاحش می‌کند.
 * اجرا:  php project/index.php
 */

// --- بارگذاری نسخه‌ی «قبل» ---
require_once __DIR__ . '/before/TransactionResult.php';
require_once __DIR__ . '/before/PaymentMethod.php';
require_once __DIR__ . '/before/ZarinPalGateway.php';
require_once __DIR__ . '/before/SecurePayGateway.php';
require_once __DIR__ . '/before/CashOnDeliveryGateway.php';
require_once __DIR__ . '/before/CheckoutService.php';

// --- بارگذاری نسخه‌ی «بعد» (بدون تداخل نام: فضای نام جدا) ---
require_once __DIR__ . '/after/TransactionResult.php';
require_once __DIR__ . '/after/PaymentGateway.php';
require_once __DIR__ . '/after/RefundableGateway.php';
require_once __DIR__ . '/after/ZarinPalGateway.php';
require_once __DIR__ . '/after/SecurePayGateway.php';
require_once __DIR__ . '/after/CashOnDeliveryGateway.php';
require_once __DIR__ . '/after/CheckoutService.php';

use LspAfter\CashOnDeliveryGateway as FixedCash;
use LspAfter\CheckoutService as FixedCheckout;
use LspAfter\SecurePayGateway as FixedSecurePay;
use LspAfter\ZarinPalGateway as FixedZarinPal;
use LspBefore\CashOnDeliveryGateway as BrokenCash;
use LspBefore\CheckoutService as BrokenCheckout;
use LspBefore\SecurePayGateway as BrokenSecurePay;
use LspBefore\ZarinPalGateway as BrokenZarinPal;

echo str_repeat('=', 58) . PHP_EOL;
echo '  درگاه‌های پرداخت — پروژه‌ی اصل جایگزینی لیسکوف' . PHP_EOL;
echo str_repeat('=', 58) . PHP_EOL . PHP_EOL;

// ============================ نسخه‌ی «قبل» ============================
echo '--- [قبل] پرداخت از سه درگاه: همه‌چیز خوب به نظر می‌رسد ---' . PHP_EOL;
$amount = 250_000;

/** @var array<int, \LspBefore\PaymentMethod> $beforeGateways */
$beforeGateways = [
    new BrokenZarinPal(),
    new BrokenSecurePay(),
    new BrokenCash(),
];

foreach ($beforeGateways as $gateway) {
    echo '  ' . $gateway->pay($amount)->line() . PHP_EOL;
}

echo PHP_EOL . '--- [قبل] استرداد گروهی: همان کد، همین‌جا می‌شکند ---' . PHP_EOL;

try {
    // سرویس فکر می‌کند با PaymentMethod کار می‌کند؛ فرزند سوم قرارداد را می‌شکند
    (new BrokenCheckout())->batchRefund($beforeGateways, $amount);
    echo '  (همه استرداد شدند)' . PHP_EOL;
} catch (\BadMethodCallException $e) {
    echo '✘ کل فرآیند در وسط کار مُرد: ' . $e->getMessage() . PHP_EOL;
    echo '  دقت کنید: درگاه سوم (پرداخت امن) هرگز پردازش نشد — قربانیِ بی‌گناه!' . PHP_EOL;
}

// ============================ نسخه‌ی «بعد» ============================
echo PHP_EOL . '--- [بعد] بازطراحی: دو قرارداد به‌جای یک فرضِ اشتباه ---' . PHP_EOL;

$fixedCheckout = new FixedCheckout();

/** @var array<int, \LspAfter\PaymentGateway> $allGateways */
$allGateways = [
    new FixedZarinPal(),
    new FixedSecurePay(),
    new FixedCash(),
];

foreach ($allGateways as $gateway) {
    echo '  ' . $fixedCheckout->pay($gateway, $amount)->line() . PHP_EOL;
}

// استرداد گروهی فقط روی درگاه‌های «قابل استرداد» — بدون ریسک
echo PHP_EOL . 'استرداد گروهیِ فقط درگاه‌های آنلاین:' . PHP_EOL;
$fixedCheckout->batchRefund([new FixedZarinPal(), new FixedSecurePay()], $amount);
echo '✔ هر دو درگاه بدون استثنا استرداد شدند' . PHP_EOL;

// --- تست دستی: مرزِ قرارداد، جای خطاست نه دلِ منطق ---
echo PHP_EOL . str_repeat('-', 58) . PHP_EOL;
echo 'تست دستی: اگر درگاه نقدی را به استرداد بدهیم چه می‌شود؟' . PHP_EOL;
echo str_repeat('-', 58) . PHP_EOL;

try {
    // PHP خودش TypeError می‌دهد: CashOnDeliveryGateway اصلاً RefundableGateway نیست
    $fixedCheckout->refund(new FixedCash(), 'TX-1234', $amount);
    echo '✘ نباید به اینجا می‌رسید!' . PHP_EOL;
} catch (TypeError $e) {
    echo '✔ خطای نوع در «مرز» رد شد — پیش از آنکه تراکنش نصفه‌کاره بسازد:' . PHP_EOL;
    echo '  ' . substr($e->getMessage(), 0, 110) . '...' . PHP_EOL;
}

echo PHP_EOL . str_repeat('=', 58) . PHP_EOL;
echo 'پایان — فرزندِ صادق یا کلِ قرارداد والد را نگه می‌دارد، یا اصلاً فرزند آن نیست.' . PHP_EOL;
