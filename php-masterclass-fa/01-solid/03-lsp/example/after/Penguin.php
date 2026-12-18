<?php

declare(strict_types=1);

require_once __DIR__ . '/Bird.php';

/**
 * پنگوئن: دیگر مجبور به دروغ نیست.
 * فقط Bird است (غذا می‌خورد)؛ چون FlyingBird نیست، کسی هم انتظار پرواز از او ندارد.
 */
final class Penguin extends Bird
{
    public function eat(): string
    {
        return "{$this->name} ماهی شکار می‌کند";
    }

    public function swim(): string
    {
        return "{$this->name} زیر آب شنا می‌کند (پرواز فقط برای پرندگانِ پرنده!)";
    }
}
