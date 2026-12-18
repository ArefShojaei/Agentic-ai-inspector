<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی یادگار (Memento)
 * ذخیره و بازیابی وضعیت یک شیء بدون افشای جزئیات داخلی‌اش.
 * اجرا: php example/example.php
 */

/** یادگار: عکس فوریِ فقط-خواندنی از وضعیت — هیچ متدی برای تغییر ندارد */
final class Snapshot
{
    public function __construct(
        public readonly string $title,   // برچسب برای نمایش
        public readonly int $hp,          // مقدار زندگی
        public readonly int $x,           // موقعیت افقی
    ) {
    }
}

/** خالق (Originator): شیءای که وضعیتش مهم است */
final class Player
{
    public function __construct(
        private int $hp = 100,
        private int $x = 0,
    ) {
    }

    public function hit(int $damage): void
    {
        $this->hp = max(0, $this->hp - $damage);
    }

    public function moveTo(int $x): void
    {
        $this->x = $x;
    }

    public function status(): string
    {
        return "hp={$this->hp} / x={$this->x}";
    }

    /** ساخت یادگار از وضعیت فعلی */
    public function save(string $title): Snapshot
    {
        return new Snapshot($title, $this->hp, $this->x);
    }

    /** بازیابی وضعیت از یک یادگار */
    public function restore(Snapshot $snapshot): void
    {
        $this->hp = $snapshot->hp;
        $this->x = $snapshot->x;
    }
}

// ----------------- اجرا -----------------

$player = new Player();
$history = []; // نگه‌دارنده (Caretaker) — همین یک آرایه‌ی ساده

$history[] = $player->save('شروع بازی');
echo 'ابتدا: ', $player->status(), PHP_EOL;

$player->moveTo(10);
$player->hit(30);
echo 'بعد از درگیری: ', $player->status(), PHP_EOL;

$history[] = $player->save('قبل از غول آخر');
$player->hit(80);
echo 'بعد از ضربه‌ی غول: ', $player->status(), PHP_EOL;

// برگشت به آخرین ذخیره — بدون دانستن ساختار داخلی Player
$player->restore(array_pop($history));
echo 'واگرد به آخرین ذخیره: ', $player->status(), PHP_EOL;
