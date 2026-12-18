<?php

declare(strict_types=1);

/**
 * هسته‌ی اپلیکیشن (پورت اولیه/ورودی از جنبه‌ی آداپتورها).
 * تمام منطق فروشگاه اینجاست و فقط با «پورت‌ها» (interfaceهای پوشه‌ی Port)
 * حرف می‌زند. CLI باشد یا Web، حافظه باشد یا JSON — این کلاس یکسان می‌چرخد.
 */
final class BookShopService
{
    public function __construct(
        private readonly BookCatalog $catalog,
        private readonly OrderRepository $orders,
    ) {
    }

    /** @return list<Book> */
    public function listBooks(): array
    {
        return $this->catalog->all();
    }

    public function getBook(int $id): Book
    {
        return $this->catalog->find($id)
            ?? throw new BookNotFoundException($id);
    }

    public function addToCart(Cart $cart, int $bookId): Book
    {
        $book = $this->getBook($bookId);
        $cart->add($book);

        return $book;
    }

    public function placeOrder(Cart $cart): Order
    {
        if ($cart->isEmpty()) {
            throw new DomainException('سبد خرید خالی است؛ سفارشی برای ثبت نیست.');
        }

        $order = Order::fromCart($cart, $this->orders->count() + 1);
        $this->orders->save($order);
        $cart->clear();

        return $order;
    }

    public function ordersCount(): int
    {
        return $this->orders->count();
    }
}
