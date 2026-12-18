<?php

declare(strict_types=1);

/**
 * آداپتور اولیه (ورودی) — رابط وب (شبیه‌سازی‌شده).
 * دقیقاً همان BookShopService هسته را صدا می‌زند که CliAdapter صدا می‌زند؛
 * فقط به‌جای متن، HTML رندر می‌کند. جابه‌جایی آداپتور، هسته را لمس نمی‌کند.
 */
final class WebAdapter
{
    public function __construct(
        private readonly BookShopService $shop,
    ) {
    }

    /** صفحه‌ی فهرست کتاب‌ها */
    public function catalogPage(): string
    {
        $rows = '';

        foreach ($this->shop->listBooks() as $book) {
            $rows .= sprintf(
                "        <tr><td>%d</td><td>%s</td><td>%s</td></tr>\n",
                self::e($book->id),
                self::e($book->title),
                self::e($book->formattedPrice()),
            );
        }

        return "<h2>کاتالوگ کتاب‌ها</h2>\n<table>\n        <tr><th>#</th><th>عنوان</th><th>قیمت</th></tr>\n{$rows}</table>";
    }

    /** جریان خرید: افزودن به سبد و ثبت سفارش، در قالب یک پاسخ HTML */
    public function checkoutFlow(Cart $cart, int ... $bookIds): string
    {
        $log = '';

        foreach ($bookIds as $id) {
            try {
                $book = $this->shop->addToCart($cart, $id);
                $log .= sprintf('<li>%s</li>', self::e("«{$book->title}» به سبد اضافه شد."));
            } catch (BookNotFoundException $e) {
                $log .= sprintf('<li class="error">%s</li>', self::e($e->getMessage()));
            }
        }

        try {
            $order = $this->shop->placeOrder($cart);
            $log .= sprintf(
                '<li><strong>%s</strong> — مبلغ: %s</li>',
                self::e("سفارش {$order->orderNumber} ثبت شد"),
                self::e(number_format($order->total) . ' تومان'),
            );
        } catch (DomainException $e) {
            $log .= sprintf('<li class="error">%s</li>', self::e($e->getMessage()));
        }

        return "<h2>جریان خرید</h2>\n<ul>\n        {$log}</ul>";
    }

    /** فرار دادن خروجی — همان قانون View در MVC، این‌بار در آداپتور وب */
    private static function e(null|string|int|float $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
