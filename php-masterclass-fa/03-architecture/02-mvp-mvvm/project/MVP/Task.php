<?php

declare(strict_types=1);

/**
 * موجودیت تسک — عنوان فقط‌خواندنی، وضعیت انجام قابل‌تغییر.
 */
final class Task
{
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public bool $done = false,
    ) {
    }
}
