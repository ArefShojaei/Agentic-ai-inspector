<?php

declare(strict_types=1);

/** گیرنده (Receiver): ویرایشگر متن — فقط عملیات پایه می‌شناسد (چندبایتی/mb-safe) */
final class Editor
{
    private string $text = '';

    public function insert(int $position, string $substring): void
    {
        $this->text = mb_substr($this->text, 0, $position)
            . $substring
            . mb_substr($this->text, $position);
    }

    public function delete(int $position, int $length): string
    {
        $removed = mb_substr($this->text, $position, $length);
        $this->text = mb_substr($this->text, 0, $position)
            . mb_substr($this->text, $position + $length);

        return $removed; // متنِ حذف‌شده را برای Undo نگه می‌داریم
    }

    public function text(): string
    {
        return $this->text;
    }
}
