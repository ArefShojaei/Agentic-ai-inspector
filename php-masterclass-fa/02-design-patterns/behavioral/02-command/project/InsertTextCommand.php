<?php

declare(strict_types=1);

/** فرمان درج متن در یک جای مشخص ویرایشگر */
final class InsertTextCommand implements Command
{
    public function __construct(
        private readonly Editor $editor,
        private readonly int $position,
        private readonly string $substring,
    ) {
    }

    public function execute(): void
    {
        $this->editor->insert($this->position, $this->substring);
    }

    public function undo(): void
    {
        // برعکسِ درج: حذف به همان طول از همان نقطه
        $this->editor->delete($this->position, mb_strlen($this->substring));
    }

    public function describe(): string
    {
        return 'درج «' . $this->substring . '» در موقعیت ' . $this->position;
    }
}
