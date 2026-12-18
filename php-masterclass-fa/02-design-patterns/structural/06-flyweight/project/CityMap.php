<?php

declare(strict_types=1);

require_once __DIR__ . '/Marker.php';
require_once __DIR__ . '/MarkerStyle.php';

/**
 * نقشه‌ی شهر: مجموعه‌ی مارکرها + آمار و پیش‌نمایش.
 */
final class CityMap
{
    /** @var array<int, Marker> */
    private array $markers = [];

    public function add(Marker $marker): void
    {
        $this->markers[] = $marker;
    }

    public function count(): int
    {
        return count($this->markers);
    }

    /** شمارش مارکرها به تفکیک نوع (حالتِ مشترک را می‌پرسیم، نه نگه‌داشتنِ مجدد) */
    public function countByType(): array
    {
        $counts = [];

        foreach ($this->markers as $marker) {
            $label = $marker->style->label;
            $counts[$label] = ($counts[$label] ?? 0) + 1;
        }

        return $counts;
    }

    /** پیش‌نمایش چند مارکرِ ابتدایی نقشه */
    public function preview(int $limit = 5): string
    {
        $lines = [];

        foreach (array_slice($this->markers, 0, $limit) as $marker) {
            $lines[] = '  ' . $marker->describe();
        }

        return implode(PHP_EOL, $lines);
    }
}
