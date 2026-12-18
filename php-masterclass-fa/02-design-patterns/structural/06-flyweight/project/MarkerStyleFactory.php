<?php

declare(strict_types=1);

require_once __DIR__ . '/MarkerStyle.php';

/**
 * کارخانه‌ی وزن‌سبک: هر نوعِ مارکر فقط یک بار ساخته و کش می‌شود؛
 * بقیه‌ی درخواست‌ها همان شیءِ مشترک را پس می‌گیرند.
 */
final class MarkerStyleFactory
{
    /** @var array<string, MarkerStyle> */
    private array $cache = [];

    public int $requests = 0;

    public function get(string $type): MarkerStyle
    {
        $this->requests++;

        // 🔑 قلبِ الگو: اول کش، بعد ساختِ تازه
        return $this->cache[$type] ??= MarkerStyle::for($type);
    }

    /** چند نوعِ یکتا واقعاً در حافظه ساخته شده است؟ */
    public function uniqueCount(): int
    {
        return count($this->cache);
    }
}
