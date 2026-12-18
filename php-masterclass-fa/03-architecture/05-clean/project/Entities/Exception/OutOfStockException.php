<?php

declare(strict_types=1);

namespace Shop\Entities\Exception;

use Shop\Entities\Book;

/**
 * خطای دامنه: موجودی کافی نیست.
 */
final class OutOfStockException extends \RuntimeException
{
    public function __construct(Book $book, int $requested)
    {
        parent::__construct(
            "موجودی «{$book->title}» کافی نیست؛ {$requested} عدد خواسته شد ولی فقط {$book->stock()} عدد موجود است.",
        );
    }
}
