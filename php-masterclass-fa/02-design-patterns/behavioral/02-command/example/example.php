<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی فرمان (Command)
 * هر عملیات یک شیء است با دو متد: اجرا (execute) و برگرداندن (undo).
 * اجرا: php example/example.php
 */

// فرمان: روشن/خاموش کردن لامپ
interface Command
{
    public function execute(): string;
    public function undo(): string;
}

final class Lamp
{
    public bool $on = false;
}

final class LampOnCommand implements Command
{
    public function __construct(private readonly Lamp $lamp)
    {
    }

    public function execute(): string
    {
        $this->lamp->on = true;

        return 'لامپ روشن شد.';
    }

    public function undo(): string
    {
        $this->lamp->on = false;

        return 'لامپ خاموش شد (واگرد).';
    }
}

final class LampOffCommand implements Command
{
    public function __construct(private readonly Lamp $lamp)
    {
    }

    public function execute(): string
    {
        $this->lamp->on = false;

        return 'لامپ خاموش شد.';
    }

    public function undo(): string
    {
        $this->lamp->on = true;

        return 'لامپ روشن شد (واگرد).';
    }
}

// تاریخچه: پشته‌ی فرمان‌های اجراشده
final class History
{
    /** @var Command[] */
    private array $executed = [];

    public function run(Command $command): string
    {
        $this->executed[] = $command;

        return $command->execute();
    }

    public function undoLast(): string
    {
        $command = array_pop($this->executed);

        return $command === null ? 'چیزی برای واگرد نیست.' : $command->undo();
    }
}

// ----------------- اجرا -----------------

$lamp = new Lamp();
$history = new History();

echo $history->run(new LampOnCommand($lamp)), PHP_EOL;  // روشن
echo $history->run(new LampOffCommand($lamp)), PHP_EOL; // خاموش
echo $history->run(new LampOnCommand($lamp)), PHP_EOL;   // دوباره روشن
echo $history->undoLast(), PHP_EOL;                     // واگرد: خاموش
echo $history->undoLast(), PHP_EOL;                     // واگرد: روشن
echo 'وضعیت نهایی لامپ: ' . ($lamp->on ? 'روشن' : 'خاموش'), PHP_EOL;
