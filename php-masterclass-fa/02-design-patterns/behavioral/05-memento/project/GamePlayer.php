<?php

declare(strict_types=1);

/**
 * بازیکن (خالق / Originator).
 * وضعیت داخلی‌اش را به‌صورت یادگار خروجی می‌دهد و از یادگار بازیابی می‌کند؛
 * بیرون از این کلاس هیچ‌کس مستقیم به فیلدها دسترسی ندارد.
 */
final class GamePlayer
{
    /** @var string[] وسایل */
    private array $inventory = [];

    public function __construct(
        private int $hp = 100,
        private int $gold = 0,
        private int $level = 1,
    ) {
    }

    public function pickUp(string $item): void
    {
        $this->inventory[] = $item;
    }

    public function earnGold(int $amount): void
    {
        $this->gold += $amount;
    }

    public function takeDamage(int $damage): void
    {
        $this->hp = max(0, $this->hp - $damage);
    }

    public function enterLevel(int $level): void
    {
        $this->level = $level;
    }

    public function status(): string
    {
        $items = $this->inventory === [] ? '—' : implode('، ', $this->inventory);

        return sprintf(
            'hp=%d | سکه=%d | مرحله=%d | وسایل: %s',
            $this->hp,
            $this->gold,
            $this->level,
            $items,
        );
    }

    /** ساخت یادگار از وضعیت فعلی — autosave همین‌جا صدا زده می‌شود */
    public function save(string $label): PlayerMemento
    {
        return new PlayerMemento(
            label: $label,
            hp: $this->hp,
            gold: $this->gold,
            level: $this->level,
            inventory: implode('، ', $this->inventory),
        );
    }

    /** بازیابی وضعیت از یادگار */
    public function restore(PlayerMemento $memento): void
    {
        $this->hp = $memento->hp;
        $this->gold = $memento->gold;
        $this->level = $memento->level;
        $this->inventory = $memento->inventory === '—'
            ? []
            : explode('، ', $memento->inventory);
    }
}
