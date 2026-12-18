<?php

declare(strict_types=1);

/**
 * پلی‌لیست — پیمایش با Generator (yield).
 * اینجا به‌جای پیاده‌سازی دستی Iterator، خودمان «مولد» می‌نویسیم؛
 * PHP خودش موقع پیمایش، تکرارگری معادل می‌سازد و بین yieldها توقف می‌دهد.
 */
final class Playlist
{
    public function __construct(
        /** @var Song[] */
        private readonly array $songs,
    ) {
    }

    /** پخش ترتیبی: هر yield یک آهنگ است — بدون ساخت آرایه‌ی جدید */
    public function play(): Generator
    {
        foreach ($this->songs as $song) {
            yield $song;
        }
    }

    /** پخش معکوس (آخرین آهنگ اول) — باز هم بدون آرایه‌ی کپی‌شده */
    public function playReversed(): Generator
    {
        for ($i = count($this->songs) - 1; $i >= 0; $i--) {
            yield $this->songs[$i];
        }
    }

    /** آهنگ‌هایی که کوتاه‌تر از یک دقیقه‌اند — فیلتر تنبل (Lazy) */
    public function shortSongs(): Generator
    {
        foreach ($this->songs as $song) {
            if ($song->seconds < 60) {
                yield $song;
            }
        }
    }
}
