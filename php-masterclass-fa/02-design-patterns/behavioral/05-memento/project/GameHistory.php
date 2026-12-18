<?php

declare(strict_types=1);

/**
 * تاریخچه‌ی بازی (نگه‌دارنده / Caretaker).
 * فقط یادگارها را می‌شمارد و نگه می‌دارد؛ محتوایشان را نمی‌فهمد و دست نمی‌زند.
 * هر N اقدام، یک autosave خودکار می‌گیرد.
 */
final class GameHistory
{
    private const AUTOSAVE_EVERY = 2; // هر ۲ اقدام

    /** @var PlayerMemento[] */
    private array $snapshots = [];

    private int $actionsSinceSave = 0;

    /** ثبت یک اقدام بازی؛ به‌طور خودکار یادگار می‌گیرد (autosave) */
    public function recordAction(GamePlayer $player, string $actionLabel): void
    {
        $this->actionsSinceSave++;

        if ($this->actionsSinceSave >= self::AUTOSAVE_EVERY) {
            $this->snapshots[] = $player->save('ذخیره‌ی خودکار بعد از: ' . $actionLabel);
            $this->actionsSinceSave = 0;
            echo "  [AUTOSAVE] ثبت شد بعد از «{$actionLabel}»", PHP_EOL;
        }
    }

    /** ذخیره‌ی دستی (مثل ذخیره‌ی بازیکن با دکمه) */
    public function manualSave(GamePlayer $player): void
    {
        $this->snapshots[] = $player->save('ذخیره‌ی دستی');
        $this->actionsSinceSave = 0;
        echo '  [SAVE] ذخیره‌ی دستی انجام شد.', PHP_EOL;
    }

    /** برگشت به آخرین ذخیره */
    public function restoreLast(GamePlayer $player): ?PlayerMemento
    {
        $memento = array_pop($this->snapshots);

        if ($memento === null) {
            return null;
        }

        $player->restore($memento);
        $this->actionsSinceSave = 0;

        return $memento;
    }

    /** فهرست ذخیره‌های باقی‌مانده (جدیدترین آخر) */
    public function listSaves(): array
    {
        return array_map(static fn (PlayerMemento $m) => $m->label, $this->snapshots);
    }

    public function count(): int
    {
        return count($this->snapshots);
    }
}
