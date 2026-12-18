<?php

declare(strict_types=1);

/** یک آهنگ در پلی‌لیست */
final class Song
{
    public function __construct(
        public readonly string $title,
        public readonly int $seconds,
    ) {
    }

    public function durationLabel(): string
    {
        return sprintf('%d:%02d', intdiv($this->seconds, 60), $this->seconds % 60);
    }
}
