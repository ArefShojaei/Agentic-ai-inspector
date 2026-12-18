<?php

declare(strict_types=1);

/** فرمان حذف متن از یک جای مشخص ویرایشگر */
final class DeleteTextCommand implements Command
{
    private string $removed = ''; // متن حذف‌شده — برای واگرد لازم است

    public function __construct(
        private readonly Editor $editor,
        private readonly int $position,
        private readonly int $length,
    ) {
    }

    public function execute(): void
    {
        $this->removed = $this->editor->delete($this->position, $this->length);
    }

    public function undo(): void
    {
        // برعکسِ حذف: درج دوباره‌ی همان متن حذف‌شده در همان نقطه
        $this->editor->insert($this->position, $this->removed);
    }

    public function describe(): string
    {
        return 'حذف ' . $this->length . ' کاراکتر از موقعیت ' . $this->position;
    }
}
