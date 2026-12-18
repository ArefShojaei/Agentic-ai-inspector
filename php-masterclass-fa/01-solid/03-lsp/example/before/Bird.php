<?php

declare(strict_types=1);

/**
 * پرنده‌ی انتزاعی — با فرضِ اشتباه: «همه‌ی پرنده‌ها پرواز می‌کنند».
 * این فرض، قرارداد والد را برای همه‌ی فرزندان تضمین‌ناپذیر می‌کند.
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

    // همه‌ی پرنده‌ها پرواز می‌کنند... واقعاً؟
    abstract public function fly(): string;
}
