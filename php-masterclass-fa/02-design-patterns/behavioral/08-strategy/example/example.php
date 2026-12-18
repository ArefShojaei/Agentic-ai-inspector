<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی راهبرد (Strategy)
 * یک عملیات (محاسبه هزینه‌ی ارسال) با الگوریتم‌های قابل‌تعویض.
 * اجرا: php example/example.php
 */

final class Cart
{
    public function __construct(public readonly int $total)
    {
    }
}

/** قرارداد راهبرد: یک الگوریتمِ قابل‌تعویض */
interface ShippingStrategy
{
    public function cost(Cart $cart): int; // تومان
    public function label(): string;
}

final class PostStrategy implements ShippingStrategy
{
    public function cost(Cart $cart): int
    {
        return 45_000; // ثابت پستی
    }

    public function label(): string
    {
        return 'پست پیشتاز';
    }
}

final class TipaxStrategy implements ShippingStrategy
{
    public function label(): string
    {
        return 'تیپاکس';
    }

    public function cost(Cart $cart): int
    {
        // زیر ۵۰۰ هزار تومان: درصدی؛ بالاتر: رایگان
        return $cart->total >= 500_000 ? 0 : (int) ($cart->total * 0.05);
    }
}

/** سرویس ارسال — راهبرد را از بیرون می‌گیرد و قابل تعویض است */
final class ShippingService
{
    public function __construct(private ShippingStrategy $strategy)
    {
    }

    public function setStrategy(ShippingStrategy $strategy): void
    {
        $this->strategy = $strategy; // تعویض الگوریتم در زمان اجرا
    }

    public function calculate(Cart $cart): int
    {
        return $this->strategy->cost($cart);
    }
}

// ----------------- اجرا -----------------

$service = new ShippingService(new PostStrategy());
$small = new Cart(300_000);

echo 'سبد ۳۰۰,۰۰۰ تومانی:', PHP_EOL;
echo '  با پست: ', number_format($service->calculate($small)), ' تومان', PHP_EOL;

$service->setStrategy(new TipaxStrategy());
echo '  با تیپاکس: ', number_format($service->calculate($small)), ' تومان (تعویض در زمان اجرا)', PHP_EOL;

$big = new Cart(600_000);
echo 'سبد ۶۰۰,۰۰۰ تومانی با همان تیپاکس: ', number_format($service->calculate($big)), ' تومان (ارسال رایگان)', PHP_EOL;
