<?php

declare(strict_types=1);

/**
 * انتزاعِ دیتابیس — هر دو سطح (بالا و پایین) به همین تکیه می‌کنند.
 */
interface DatabaseConnection
{
    public function query(string $sql): string;
}
