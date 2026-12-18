<?php

declare(strict_types=1);

/**
 * تاریخچه‌ی فرمان‌ها: دو پشته‌ی مجزا.
 * undoStack: فرمان‌های اجراشده — برای Ctrl+Z
 * redoStack: فرمان‌های واگردشده — برای Ctrl+Y
 */
final class CommandHistory
{
    /** @var Command[] */
    private array $undoStack = [];

    /** @var Command[] */
    private array $redoStack = [];

    public function execute(Command $command): void
    {
        $command->execute();
        $this->undoStack[] = $command;
        $this->redoStack = []; // هر دستور جدید، تاریخچه‌ی Redo را پاک می‌کند
    }

    public function undo(): ?Command
    {
        $command = array_pop($this->undoStack);

        if ($command === null) {
            return null;
        }

        $command->undo();
        $this->redoStack[] = $command;

        return $command;
    }

    public function redo(): ?Command
    {
        $command = array_pop($this->redoStack);

        if ($command === null) {
            return null;
        }

        $command->execute();
        $this->undoStack[] = $command;

        return $command;
    }

    /** فهرست دستورهای اجراشده‌ی فعال (جدیدترین آخر) */
    public function listExecuted(): array
    {
        return array_map(static fn (Command $c) => $c->describe(), $this->undoStack);
    }

    public function countUndoable(): int
    {
        return count($this->undoStack);
    }

    public function countRedoable(): int
    {
        return count($this->redoStack);
    }
}
