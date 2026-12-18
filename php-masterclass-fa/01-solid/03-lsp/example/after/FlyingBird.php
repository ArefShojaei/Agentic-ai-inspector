<?php

declare(strict_types=1);

require_once __DIR__ . '/Bird.php';

/**
 * زیرقراردادِ «پرنده‌ی پرنده‌بازی»: اینجا و فقط اینجا پرواز تضمین می‌شود.
 */
abstract class FlyingBird extends Bird
{
    abstract public function fly(): string;
}
