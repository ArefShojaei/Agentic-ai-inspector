<?php

declare(strict_types=1);

/**
 * پشته (Stack) دست‌ساز — LIFO: آخرین‌وارد، اولین‌خارج
 *
 * پیاده‌سازی با بافر آرایه‌ای + اشاره‌گر top؛ رشد خودکار هنگام پر شدن.
 *
 * جدول پیچیدگی:
 * | عملیات | پیچیدگی | توضیح                                  |
 * |--------|---------|----------------------------------------|
 * | push   | O(1) آموریز | نوشتن روی top++ (رشد گاه‌به‌گاه)   |
 * | pop    | O(1)    | خواندن top-- و برگرداندن              |
 * | peek   | O(1)    | نگاه به بالای پشته بدون برداشتن        |
 * | isEmpty / count | O(1) | با شمارنده                             |
 */
final class Stack
{
    /** @var array<int, mixed> */
    private array $items;

    /** اندیس آخرین عنصر؛ -1 یعنی پشته خالی */
    private int $top = -1;

    private int $capacity;

    public function __construct(int $capacity = 8)
    {
        if ($capacity < 1) {
            throw new InvalidArgumentException('ظرفیت باید حداقل ۱ باشد');
        }
        $this->capacity = $capacity;
        $this->items = array_fill(0, $capacity, null);
    }

    /** گذاشتن روی پشته */
    public function push(mixed $value): void
    {
        if ($this->top + 1 === $this->capacity) {
            $this->grow();
        }
        $this->items[++$this->top] = $value;
    }

    /** برداشتن از پشته */
    public function pop(): mixed
    {
        if ($this->top === -1) {
            throw new RuntimeException('پشته خالی است؛ pop ممکن نیست');
        }
        $value = $this->items[$this->top];
        $this->items[$this->top--] = null;
        return $value;
    }

    /** نگاه به بالای پشته بدون برداشتن */
    public function peek(): mixed
    {
        if ($this->top === -1) {
            throw new RuntimeException('پشته خالی است؛ peek ممکن نیست');
        }
        return $this->items[$this->top];
    }

    public function isEmpty(): bool
    {
        return $this->top === -1;
    }

    public function count(): int
    {
        return $this->top + 1;
    }

    /** رشد هندسی ظرفیت هنگام پر شدن */
    private function grow(): void
    {
        $this->items = array_merge($this->items, array_fill(0, $this->capacity, null));
        $this->capacity *= 2;
    }
}
