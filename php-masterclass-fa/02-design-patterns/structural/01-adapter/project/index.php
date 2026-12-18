<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: اتصال دو درگاه پرداخت قدیمی به یک API واحد
 * سرویس پرداخت فقط PaymentGateway می‌شناسد؛ هویت واقعی درگاه‌ها پشت هم‌سازها پنهان است.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/PaymentGateway.php';
require_once __DIR__ . '/PaymentResult.php';
require_once __DIR__ . '/SadadLegacySdk.php';
require_once __DIR__ . '/ZarinpalOldLibrary.php';
require_once __DIR__ . '/SadadAdapter.php';
require_once __DIR__ . '/ZarinpalAdapter.php';

/**
 * سرویس پرداخت فروشگاه — این کلاس هرگز قرار نیست تغییر کند وقتی درگاه سوم می‌آید.
 */
final class CheckoutService
{
    /** @var array<int, PaymentGateway> */
    private array $gateways = [];

    public function addGateway(PaymentGateway $gateway): void
    {
        $this->gateways[] = $gateway;
    }

    public function payWithFirst(int $amountRial, string $description): PaymentResult
    {
        if ($this->gateways === []) {
            throw new RuntimeException('هیچ درگاهی ثبت نشده است');
        }

        return $this->gateways[0]->charge($amountRial, $description);
    }

    public function payWithCheapest(int $amountRial, string $description): PaymentResult
    {
        $lastResult = null;

        foreach ($this->gateways as $gateway) {
            $lastResult = $gateway->charge($amountRial, $description);

            if ($lastResult->success) {
                return $lastResult;
            }

            echo '  ↳ درگاه ', $gateway->name(), ' ناموفق بود؛ سراغ بعدی می‌رویم', PHP_EOL;
        }

        return $lastResult ?? new PaymentResult(false, '', 'درگاهی موجود نیست');
    }
}

// ---- آماده‌سازی: دو درگاه قدیمی با دو هم‌ساز به یک قرارداد تبدیل می‌شوند ----
$sadad = new SadadAdapter(new SadadLegacySdk());
$zarinpal = new ZarinpalAdapter(new ZarinpalOldLibrary());

echo "══════ ۱) پرداخت با سداد (تبدیل ریال→تومان پشت صحنه) ══════", PHP_EOL;
$r1 = $sadad->charge(250_000, 'خرید کتاب');
echo $sadad->name(), ': ', $r1, PHP_EOL;
echo $sadad->refund($r1->referenceId), PHP_EOL;

echo PHP_EOL, "══════ ۲) پرداخت با زرین‌پال قدیمی ══════", PHP_EOL;
$r2 = $zarinpal->charge(480_000, 'خرید دوره آموزشی');
echo $zarinpal->name(), ': ', $r2, PHP_EOL;

echo PHP_EOL, "══════ ۳) مبلغ کمتر از حداقل زرین‌پال → خطای ترجمه‌شده ══════", PHP_EOL;
$r3 = $zarinpal->charge(5_000, 'تست');
echo $r3, PHP_EOL;

echo PHP_EOL, "══════ ۴) سرویس پرداخت با قرارداد واحد (fallback بین درگاه‌ها) ══════", PHP_EOL;
$checkout = new CheckoutService();
$checkout->addGateway($zarinpal);
$checkout->addGateway($sadad);
echo 'پرداخت ۵,۰۰۰ ریالی (برای زرین‌پال کم است؛ سداد پاسخ می‌دهد):', PHP_EOL;
echo $checkout->payWithCheapest(5_000, 'تست سقوط‌پذیری'), PHP_EOL;

echo PHP_EOL, '✔ CheckoutService فقط PaymentGateway را می‌شناسد؛ درگاه سوم یعنی یک Adaptee + یک Adapter، بدون دست‌زدن به سرویس.', PHP_EOL;
