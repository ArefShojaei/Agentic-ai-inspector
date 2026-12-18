<?php

declare(strict_types=1);

/**
 * آرایه‌ی پویا (Dynamic Array) — پیاده‌سازی دست‌ساز
 *
 * همان کاری که PHP در پشت پرده برای array انجام می‌دهد، اینجا با دست:
 * یک بافر با ظرفیت ثابت که وقتی پر می‌شود، دوبرابر می‌شود (رشد هندسی).
 * شمارنده‌های moves و resizes «هزینه‌ی پنهان» را قابل‌دیدن می‌کنند.
 *
 * جدول پیچیدگی عملیات:
 * | عملیات        | پیچیدگی        | توضیح                                        |
 * |---------------|----------------|----------------------------------------------|
 * | push / pop    | O(1) آموریز    | pop و push خالی جابه‌جایی ندارد؛ رشد گاهی O(n) |
 * | unshift/shift | O(n)           | همه‌ی عناصر یک خانه جابه‌جا می‌شوند              |
 * | insertAt/removeAt | O(n)        | به‌طور میانگین نصف عناصر جابه‌جا می‌شوند          |
 * | get / set     | O(1)           | دسترسی مستقیم با اندیس                        |
 * | count         | O(1)           | اندازه جداگانه شمرده می‌شود                     |
 */
final class DynamicArray
{
    /** @var array<int, mixed> بافر اصلی با ظرفیت ثابت (خانه‌های خالی null) */
    private array $data;

    private int $size = 0;
    private int $capacity;
    private readonly int $initialCapacity;

    /** شمارش جابه‌جایی عناصر — برای نمایش هزینه‌ی واقعی عملیات */
    public int $moves = 0;

    /** شمارش دفعات رشد ظرفیت */
    public int $resizes = 0;

    public function __construct(int $initialCapacity = 4)
    {
        if ($initialCapacity < 1) {
            throw new InvalidArgumentException('ظرفیت اولیه باید حداقل ۱ باشد');
        }
        $this->initialCapacity = $initialCapacity;
        $this->capacity = $initialCapacity;
        $this->data = array_fill(0, $initialCapacity, null);
    }

    /** افزودن به انتها — بدون هیچ جابه‌جایی (آموریز O(1)) */
    public function push(mixed $value): void
    {
        $this->ensureCapacity($this->size + 1);
        $this->data[$this->size++] = $value;
    }

    /** برداشتن از انتها */
    public function pop(): mixed
    {
        if ($this->size === 0) {
            throw new RuntimeException('آرایه خالی است؛ pop ممکن نیست');
        }
        $value = $this->data[--$this->size];
        $this->data[$this->size] = null; // آزادسازی خانه برای شفافیت
        return $value;
    }

    /** افزودن به ابتدا — کل بافر یک خانه به جلو می‌خزد (O(n)) */
    public function unshift(mixed $value): void
    {
        $this->ensureCapacity($this->size + 1);
        for ($i = $this->size; $i > 0; $i--) {
            $this->data[$i] = $this->data[$i - 1];
            $this->moves++;
        }
        $this->data[0] = $value;
        $this->size++;
    }

    /** برداشتن از ابتدا — کل بافر یک خانه به عقب می‌خزد (O(n)) */
    public function shift(): mixed
    {
        if ($this->size === 0) {
            throw new RuntimeException('آرایه خالی است؛ shift ممکن نیست');
        }
        $value = $this->data[0];
        for ($i = 0; $i < $this->size - 1; $i++) {
            $this->data[$i] = $this->data[$i + 1];
            $this->moves++;
        }
        $this->data[--$this->size] = null;
        return $value;
    }

    /** درج در اندیس دلخواه (بین 0 تا size) */
    public function insertAt(int $index, mixed $value): void
    {
        if ($index < 0 || $index > $this->size) {
            throw new OutOfRangeException("اندیس {$index} خارج از بازه‌ی مجاز است");
        }
        $this->ensureCapacity($this->size + 1);
        for ($i = $this->size; $i > $index; $i--) {
            $this->data[$i] = $this->data[$i - 1];
            $this->moves++;
        }
        $this->data[$index] = $value;
        $this->size++;
    }

    /** حذف از اندیس دلخواه و بازگرداندن مقدار */
    public function removeAt(int $index): mixed
    {
        if ($index < 0 || $index >= $this->size) {
            throw new OutOfRangeException("اندیس {$index} خارج از بازه‌ی مجاز است");
        }
        $value = $this->data[$index];
        for ($i = $index; $i < $this->size - 1; $i++) {
            $this->data[$i] = $this->data[$i + 1];
            $this->moves++;
        }
        $this->data[--$this->size] = null;
        return $value;
    }

    /** دسترسی مستقیم O(1) */
    public function get(int $index): mixed
    {
        if ($index < 0 || $index >= $this->size) {
            throw new OutOfRangeException("اندیس {$index} خارج از بازه‌ی مجاز است");
        }
        return $this->data[$index];
    }

    public function set(int $index, mixed $value): void
    {
        if ($index < 0 || $index >= $this->size) {
            throw new OutOfRangeException("اندیس {$index} خارج از بازه‌ی مجاز است");
        }
        $this->data[$index] = $value;
    }

    public function count(): int
    {
        return $this->size;
    }

    public function capacity(): int
    {
        return $this->capacity;
    }

    /** @return array<int, mixed> فقط عناصر واقعی (بدون خانه‌های خالی) */
    public function toArray(): array
    {
        return array_slice($this->data, 0, $this->size);
    }

    public function resetCounters(): void
    {
        $this->moves = 0;
        $this->resizes = 0;
    }

    /** اگر ظرفیت تمام شد، بافر را دوبرابر می‌کنیم (رشد هندسی) */
    private function ensureCapacity(int $needed): void
    {
        if ($needed <= $this->capacity) {
            return;
        }
        $newCapacity = $this->capacity * 2;
        $newData = array_fill(0, $newCapacity, null);
        for ($i = 0; $i < $this->size; $i++) {
            $newData[$i] = $this->data[$i];
            $this->moves++; // کپی عناصر به بافر جدید — همان هزینه‌ی رشد
        }
        $this->data = $newData;
        $this->capacity = $newCapacity;
        $this->resizes++;
    }
}
