<?php

declare(strict_types=1);

/**
 * کنترلر کتاب‌ها: لیست، جزئیات و سبد خرید.
 * نکته‌ی MVC: کنترلر فقط هماهنگ می‌کند — از Model می‌گیرد و به View می‌دهد؛
 * هیچ HTML و هیچ قاعده‌ی کسب‌وکار در آن نیست.
 */
final class BookController
{
    public function __construct(
        private readonly BookRepository $books,
        private readonly Cart $cart,
        private readonly View $view,
    ) {
    }

    /** GET / — فهرست همه‌ی کتاب‌ها */
    public function index(): string
    {
        return $this->view->render('books/index', [
            'books' => $this->books->all(),
            'title' => 'فهرست کتاب‌ها',
        ]);
    }

    /** GET /book/{id} — صفحه‌ی یک کتاب */
    public function show(int $id): string
    {
        $book = $this->books->find($id);

        if ($book === null) {
            return $this->view->render('errors/404', ['title' => 'پیدا نشد']);
        }

        return $this->view->render('books/show', [
            'book' => $book,
            'title' => $book->title,
        ]);
    }

    /** POST /cart/add/{id} — افزودن به سبد (در وب واقعی: ریدایرکت به /cart) */
    public function addToCart(int $id): string
    {
        $book = $this->books->find($id);

        if ($book === null) {
            return $this->view->render('errors/404', ['title' => 'پیدا نشد']);
        }

        $this->cart->add($book);

        // در اپ واقعی اینجا redirect می‌زنیم؛ در شبیه‌سازی CLI مستقماً سبد را نشان می‌دهیم
        return $this->view->render('cart/index', [
            'cart' => $this->cart,
            'notice' => "کتاب «{$book->title}» به سبد خرید اضافه شد.",
            'title' => 'سبد خرید',
        ]);
    }

    /** GET /cart — نمایش سبد خرید */
    public function cart(): string
    {
        return $this->view->render('cart/index', [
            'cart' => $this->cart,
            'notice' => null,
            'title' => 'سبد خرید',
        ]);
    }
}
