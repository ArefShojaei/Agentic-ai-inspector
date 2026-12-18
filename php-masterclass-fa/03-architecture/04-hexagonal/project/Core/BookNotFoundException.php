<?php

declare(strict_types=1);

/**
 * خطای هسته: کتابی که در کاتالوگ نیست.
 */
final class BookNotFoundException extends DomainException
{
    public function __construct(public readonly int $bookId)
    {
        parent::__construct("کتاب شماره {$bookId} در کاتالوگ وجود ندارد.");
    }
}
