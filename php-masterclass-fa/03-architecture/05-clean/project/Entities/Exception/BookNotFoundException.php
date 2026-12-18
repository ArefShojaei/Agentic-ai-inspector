<?php

declare(strict_types=1);

namespace Shop\Entities\Exception;

/**
 * خطای دامنه: کتاب در کاتالوگ نیست.
 */
final class BookNotFoundException extends \RuntimeException
{
    public function __construct(int $bookId)
    {
        parent::__construct("کتاب شماره {$bookId} در کاتالوگ یافت نشد.");
    }
}
