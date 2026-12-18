<?php

declare(strict_types=1);

/**
 * Presentation: کنترلر CLI فروشگاه.
 * فقط ورودی را می‌گیرد، سرویس‌های Application را صدا می‌زند و خروجی
 * متنی چاپ می‌کند. نه SQL می‌داند، نه نحوه‌ی ذخیره‌ی سفارش، نه قواعد سبد.
 * خطاهای دامنه را به پیام کاربر (نه stack trace) ترجمه می‌کند.
 */
final class BookShopController
{
    public function __construct(
        private readonly ListBooksService $listBooks,
        private readonly AddToCartService $addToCart,
        private readonly PlaceOrderService $placeOrder,
    ) {
    }

    /** درخواست: فهرست کتاب‌ها */
    public function home(): void
    {
        $this->line('📚 [صفحه‌ی فهرست] کاتالوگ کتاب‌فروشی مِتِد:');

        foreach ($this->listBooks->execute() as $book) {
            $this->line("   {$book->id}. {$book->title} — {$book->author} ({$book->formattedPrice()})");
        }
    }

    /** درخواست: افزودن کتاب به سبد */
    public function addToCart(Cart $cart, int $bookId): void
    {
        $this->line("🛒 [درخواست: افزودن کتاب {$bookId} به سبد]");

        try {
            $book = $this->addToCart->execute($cart, $bookId);
        } catch (BookNotFoundException $e) {
            $this->line("   ✖ خطا: {$e->getMessage()}");

            return;
        }

        $this->line("   ✔ «{$book->title}» به سبد اضافه شد. (سبد: {$cart->count()} جلد)");
    }

    /** درخواست: نمایش سبد خرید */
    public function cart(Cart $cart): void
    {
        $this->line('🧺 [صفحه‌ی سبد خرید]');

        if ($cart->isEmpty()) {
            $this->line('   سبد خالی است.');

            return;
        }

        foreach ($cart->items() as $item) {
            $lineTotal = number_format($item['book']->price * $item['qty']);
            $this->line("   • {$item['book']->title} × {$item['qty']} = {$lineTotal} تومان");
        }

        $this->line('   ─ جمع کل: ' . number_format($cart->total()) . ' تومان');
    }

    /** درخواست: ثبت سفارش */
    public function checkout(Cart $cart): void
    {
        $this->line('📦 [درخواست: ثبت سفارش]');

        try {
            $order = $this->placeOrder->execute($cart);
        } catch (DomainException $e) {
            $this->line("   ✖ خطا: {$e->getMessage()}");

            return;
        }

        $this->line("   ✔ سفارش {$order->orderNumber} ثبت شد — مبلغ: " . number_format($order->total) . ' تومان');
    }

    private function line(string $text): void
    {
        echo $text . PHP_EOL;
    }
}
