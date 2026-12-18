<?php

declare(strict_types=1);

/**
 * صف FIFO با بافر حلقه‌ای (Circular Buffer) + صف دوطرفه (Deque)
 *
 * کلیدحفه‌ی صف حلقه‌ای: head و size جدا هستند؛ با فرمول (head + i) % capacity
 * بافر «دور می‌زند» و دیگر هیچ جابه‌جایی‌ای لازم نیست — برخلاف array_shift.
 *
 * جدول پیچیدگی (صف حلقه‌ای):
 * | عملیات  | پیچیدگی | توضیح                                     |
 * |---------|---------|-------------------------------------------|
 * | enqueue | O(1) آموریز | نوشتن در (head+size) mod cap؛ رشد گاهی |
 * | dequeue | O(1)    | فقط head یک خانه جلو می‌رود                |
 * | front   | O(1)    | نگاه به ابتدای صف                          |
 *
 * جدول پیچیدگی (Deque حلقه‌ای): pushFront/pushBack/popFront/popBack همه O(1) آموریز.
 */

/** صف FIFO با بافر حلقه‌ای */
final class Queue
{
    /** @var array<int, mixed> */
    private array $buffer;

    private int $capacity;
    private int $head = 0; // اندیس عنصر اول
    private int $size = 0;

    public function __construct(int $capacity = 8)
    {
        if ($capacity < 1) {
            throw new InvalidArgumentException('ظرفیت باید حداقل ۱ باشد');
        }
        $this->capacity = $capacity;
        $this->buffer = array_fill(0, $capacity, null);
    }

    /** افزودن به انتهای صف */
    public function enqueue(mixed $value): void
    {
        if ($this->size === $this->capacity) {
            $this->grow(); // بافر پر شد؛ بازچینش از خانه‌ی صفر
        }
        $tail = ($this->head + $this->size) % $this->capacity; // فرمول چرخش
        $this->buffer[$tail] = $value;
        $this->size++;
    }

    /** برداشتن از ابتدای صف — بدون هیچ جابه‌جایی */
    public function dequeue(): mixed
    {
        if ($this->size === 0) {
            throw new RuntimeException('صف خالی است');
        }
        $value = $this->buffer[$this->head];
        $this->buffer[$this->head] = null;
        $this->head = ($this->head + 1) % $this->capacity; // فقط اشاره‌گر می‌چرخد
        $this->size--;
        return $value;
    }

    /** نگاه به ابتدای صف بدون برداشتن */
    public function front(): mixed
    {
        if ($this->size === 0) {
            throw new RuntimeException('صف خالی است');
        }
        return $this->buffer[$this->head];
    }

    public function isEmpty(): bool
    {
        return $this->size === 0;
    }

    public function count(): int
    {
        return $this->size;
    }

    public function capacity(): int
    {
        return $this->capacity;
    }

    /** اندیس فیزیکی head — برای نمایش مکانیزم چرخش */
    public function headIndex(): int
    {
        return $this->head;
    }

    /** @return array<int, mixed> محتوای صف به ترتیب منطقی (نه فیزیکی) */
    public function toArray(): array
    {
        $out = [];
        for ($i = 0; $i < $this->size; $i++) {
            $out[] = $this->buffer[($this->head + $i) % $this->capacity];
        }
        return $out;
    }

    /** رشد بافر و بازچینش عناصر از ابتدای منطقی صف */
    private function grow(): void
    {
        $new = array_fill(0, $this->capacity * 2, null);
        for ($i = 0; $i < $this->size; $i++) {
            $new[$i] = $this->buffer[($this->head + $i) % $this->capacity];
        }
        $this->buffer = $new;
        $this->head = 0;
        $this->capacity *= 2;
    }
}

/** صف دوطرفه (Double-Ended Queue) با بافر حلقه‌ای */
final class Deque
{
    /** @var array<int, mixed> */
    private array $buffer;

    private int $capacity;
    private int $head = 0;
    private int $size = 0;

    public function __construct(int $capacity = 8)
    {
        if ($capacity < 2) {
            throw new InvalidArgumentException('ظرفیت Deque باید حداقل ۲ باشد');
        }
        $this->capacity = $capacity;
        $this->buffer = array_fill(0, $capacity, null);
    }

    /** افزودن به ابتدا — head یک خانه به عقب (چرخشی) می‌رود */
    public function pushFront(mixed $value): void
    {
        $this->ensureRoom();
        $this->head = ($this->head - 1 + $this->capacity) % $this->capacity;
        $this->buffer[$this->head] = $value;
        $this->size++;
    }

    /** افزودن به انتها */
    public function pushBack(mixed $value): void
    {
        $this->ensureRoom();
        $this->buffer[($this->head + $this->size) % $this->capacity] = $value;
        $this->size++;
    }

    public function popFront(): mixed
    {
        if ($this->size === 0) {
            throw new RuntimeException('Deque خالی است');
        }
        $value = $this->buffer[$this->head];
        $this->buffer[$this->head] = null;
        $this->head = ($this->head + 1) % $this->capacity;
        $this->size--;
        return $value;
    }

    public function popBack(): mixed
    {
        if ($this->size === 0) {
            throw new RuntimeException('Deque خالی است');
        }
        $tail = ($this->head + $this->size - 1) % $this->capacity;
        $value = $this->buffer[$tail];
        $this->buffer[$tail] = null;
        $this->size--;
        return $value;
    }

    public function count(): int
    {
        return $this->size;
    }

    /** @return array<int, mixed> */
    public function toArray(): array
    {
        $out = [];
        for ($i = 0; $i < $this->size; $i++) {
            $out[] = $this->buffer[($this->head + $i) % $this->capacity];
        }
        return $out;
    }

    private function ensureRoom(): void
    {
        if ($this->size < $this->capacity) {
            return;
        }
        $new = array_fill(0, $this->capacity * 2, null);
        for ($i = 0; $i < $this->size; $i++) {
            $new[$i] = $this->buffer[($this->head + $i) % $this->capacity];
        }
        $this->buffer = $new;
        $this->head = 0;
        $this->capacity *= 2;
    }
}
