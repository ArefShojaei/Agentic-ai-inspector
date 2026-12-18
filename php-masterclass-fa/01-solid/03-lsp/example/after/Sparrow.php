<?php

declare(strict_types=1);

require_once __DIR__ . '/FlyingBird.php';

/** گنجشک: هم می‌خورد هم می‌پروید — مشمول هر دو قرارداد */
final class Sparrow extends FlyingBird
{
    public function eat(): string
    {
        return "{$this->name} دانه‌ها را نوک می‌زند";
    }

    public function fly(): string
    {
        return "{$this->name} در آسمان پیمایش می‌کند";
    }
}
