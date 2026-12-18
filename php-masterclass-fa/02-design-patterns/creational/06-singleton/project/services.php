<?php

declare(strict_types=1);

require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/Config.php';

/**
 * سرویس سفارش — بدون تزریق؛ خودش سراغ تک‌نمونه‌ها می‌رود (و این دقیقاً نقطه‌ضعف الگوست!)
 */
final class OrderService
{
    public function placeOrder(string $product, int $qty): void
    {
        $logger = Logger::getInstance();
        $config = Config::getInstance();

        if ($qty > (int) $config->get('max_basket', 50)) {
            $logger->error("تعداد {$qty} برای «{$product}» از سقف سبد بیشتر است");

            return;
        }

        $logger->info("سفارش ثبت شد: {$product} × {$qty}");
    }
}

/**
 * سرویس پرداخت — همان مسیر: سراغ نمونه‌های سراسری می‌رود
 */
final class PaymentService
{
    public function charge(int $amount): void
    {
        $logger = Logger::getInstance();
        $config = Config::getInstance();

        $logger->info(
            sprintf('پرداخت %s %s ثبت شد', number_format($amount), $config->get('currency', 'ریال'))
        );
    }
}
