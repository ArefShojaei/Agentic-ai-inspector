<?php

declare(strict_types=1);

/**
 * خطای دامنه: کتابی که در کاتالوگ نیست.
 * در لایه‌ای، خطاها هم اهل دامنه‌اند نه زیرساخت.
 */
final class BookNotFoundException extends DomainException
{
    public function __construct(public readonly int $bookId)
    {
        parent::__construct("کتاب شماره {$bookId} در کاتالوگ وجود ندارد.");
    }
}
