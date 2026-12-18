<?php

declare(strict_types=1);

/**
 * پرنده‌ی انتزاعی — فقط رفتارهایی که «همه‌ی» پرنده‌ها تضمین می‌کنند.
 * پرواز از این قرارداد حذف شده تا فرزندان به‌زور دروغ نگویند.
 */
abstract class Bird
{
    public function __construct(protected readonly string $name)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    abstract public function eat(): string;
}
