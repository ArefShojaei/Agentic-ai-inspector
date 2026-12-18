<?php

declare(strict_types=1);

/**
 * آداپتور اولیه (ورودی) — رابط خط فرمان.
 * ورودی کاربر را می‌گیرد، همان BookShopService هسته را صدا می‌زند
 * و خروجی متنی چاپ می‌کند. هیچ منطق فروشگاهی اینجا نیست.
 */
final class CliAdapter
{
    public function __construct(
        private readonly BookShopService $shop,
    ) {
    }

    /** یک سناریوی خرید کامل را روی هسته اجرا می‌کند */
    public function run(Cart $cart, int ... $bookIds): void
    {
        $this->section('🖥  آداپتور ورودی: CLI');

        $this->line('📚 کاتالوگ جاری:');
        foreach ($this->shop->listBooks() as $book) {
            $this->line("   {$book->id}. {$book->title} ({$book->formattedPrice()})");
        }

        foreach ($bookIds as $id) {
            $this->line("🛒 افزودن کتاب {$id}:");
            try {
                $book = $this->shop->addToCart($cart, $id);
            } catch (BookNotFoundException $e) {
                $this->line("   ✖ {$e->getMessage()}");

                continue;
            }
            $this->line("   ✔ «{$book->title}» اضافه شد. (سبد: {$cart->count()} جلد)");
        }

        $this->line("🧺 سبد — جمع: " . number_format($cart->total()) . ' تومان');

        try {
            $order = $this->shop->placeOrder($cart);
        } catch (DomainException $e) {
            $this->line("   ✖ {$e->getMessage()}");

            return;
        }

        $this->line("📦 سفارش {$order->orderNumber} ثبت شد — مبلغ: " . number_format($order->total) . ' تومان');
        $this->line("📊 سفارش‌های ثبت‌شده در این هسته: {$this->shop->ordersCount()}");
    }

    private function line(string $text): void
    {
        echo $text . PHP_EOL;
    }

    private function section(string $title): void
    {
        echo PHP_EOL . '──── ' . $title . ' ' . str_repeat('─', 30) . PHP_EOL;
    }
}
