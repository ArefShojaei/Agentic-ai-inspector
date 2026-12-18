<?php

declare(strict_types=1);

/**
 * کاربرد: افزودن یک کتاب به سبد خرید.
 * قاعده‌ی «کتاب باید در کاتالوگ باشد» اینجا اعمال می‌شود (نه در Controller).
 */
final class AddToCartService
{
    public function __construct(
        private readonly BookRepository $books,
    ) {
    }

    public function execute(Cart $cart, int $bookId): Book
    {
        $book = $this->books->find($bookId)
            ?? throw new BookNotFoundException($bookId); // خطای دامنه، نه خطای HTTP

        $cart->add($book);

        return $book;
    }
}
