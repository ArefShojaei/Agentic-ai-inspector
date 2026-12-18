<?php

declare(strict_types=1);

require_once __DIR__ . '/Bird.php';

/** گنجشک: پرنده‌ی «خوش‌رفتار» با قرارداد والد */
final class Sparrow extends Bird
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
