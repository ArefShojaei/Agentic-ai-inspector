<?php

declare(strict_types=1);

/**
 * روش‌های پرداخت فروشگاه — enum به‌جای رشته‌ی جادویی.
 */
enum PaymentMethod: string
{
    case OnlineGateway = 'online';
    case CashOnDelivery = 'cod';
    case CardToCard = 'card2card';

    /** برچسب فارسی برای نمایش در خروجی و فاکتور */
    public function label(): string
    {
        return match ($this) {
            self::OnlineGateway => 'پرداخت آنلاین (زرین‌پال)',
            self::CashOnDelivery => 'پرداخت در محل (COD)',
            self::CardToCard => 'کارت به کارت',
        };
    }

    /** آیا مبلغ باید همان لحظه تسویه شود؟ */
    public function settlesImmediately(): bool
    {
        return match ($this) {
            self::CashOnDelivery => false,
            self::OnlineGateway, self::CardToCard => true,
        };
    }
}
