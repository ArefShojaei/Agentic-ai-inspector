<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: ویرایشگر متن با Undo/Redo و تاریخچه‌ی دستورات.
 * هر تغییر (درج/حذف) یک فرمان (Command) است که خودش می‌داند چطور واگرد شود.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/Command.php';
require_once __DIR__ . '/Editor.php';
require_once __DIR__ . '/InsertTextCommand.php';
require_once __DIR__ . '/DeleteTextCommand.php';
require_once __DIR__ . '/CommandHistory.php';

$editor = new Editor();
$history = new CommandHistory();

function showState(Editor $editor, CommandHistory $history): void
{
    printf(
        "  متن فعلی: «%s» | قابل‌واگرد: %d | قابل‌انجام‌دوباره: %d%s",
        $editor->text(),
        $history->countUndoable(),
        $history->countRedoable(),
        PHP_EOL,
    );
}

echo '=== مرحله ۱: نوشتن جمله‌ای فارسی با سه فرمان درج ===', PHP_EOL;
$history->execute(new InsertTextCommand($editor, 0, 'سلام '));
showState($editor, $history);
$history->execute(new InsertTextCommand($editor, 5, 'دنیای ')); // درج وسط متن
showState($editor, $history);
$history->execute(new InsertTextCommand($editor, 11, 'قشنگ')); // آخر متن
showState($editor, $history);

echo PHP_EOL, '=== مرحله ۲: حذف بخشی از متن ===', PHP_EOL;
$history->execute(new DeleteTextCommand($editor, 5, 6)); // حذف «دنیای »
showState($editor, $history);

echo PHP_EOL, '=== مرحله ۳: سه‌بار Undo (Ctrl+Z) ===', PHP_EOL;
for ($i = 1; $i <= 3; $i++) {
    $command = $history->undo();
    echo "  واگرد {$i}: ", $command?->describe() ?? 'چیزی برای واگرد نیست.', PHP_EOL;
    showState($editor, $history);
}

echo PHP_EOL, '=== مرحله ۴: دو‌بار Redo (Ctrl+Y) ===', PHP_EOL;
for ($i = 1; $i <= 2; $i++) {
    $command = $history->redo();
    echo "  انجام‌دوباره {$i}: ", $command?->describe() ?? 'چیزی برای انجام‌دوباره نیست.', PHP_EOL;
    showState($editor, $history);
}

echo PHP_EOL, '=== مرحله ۵: دستور جدید، تاریخچه‌ی Redo را پاک می‌کند ===', PHP_EOL;
$history->execute(new InsertTextCommand($editor, mb_strlen($editor->text()), '!'));
showState($editor, $history);
$redo = $history->redo();
echo '  تلاش برای Redo: ', $redo?->describe() ?? 'رد شد — تاریخچه‌ی Redo با دستور جدید پاک شده است.', PHP_EOL;

echo PHP_EOL, '=== تاریخچه‌ی نهایی دستورات فعال ===', PHP_EOL;
foreach ($history->listExecuted() as $i => $description) {
    echo '  ', $i + 1, '. ', $description, PHP_EOL;
}
