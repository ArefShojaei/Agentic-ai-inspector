<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Flyweight (وزن‌سبک)
 * حالتِ مشترک (نوع درخت) بین هزاران نمونه تقسیم می‌شود؛ حالتِ یکتا فقط مختصات.
 * اجرا: php example/flyweight.php
 */

/** وزن‌سبک: حالتِ مشترکِ همه‌ی درختانِ هم‌نوع — نام، رنگ، بافتِ برگ */
final class TreeType
{
    public function __construct(
        public readonly string $name,
        public readonly string $color,
        public readonly string $texture,
    ) {
    }

    /** رندر: مختصات (حالتِ یکتا) + خودِ نوع (حالتِ مشترک) */
    public function draw(int $x, int $y): string
    {
        return sprintf('%s %s در (%d، %d)', $this->color, $this->name, $x, $y);
    }
}

/** کارخانه‌ی وزن‌سبک: هر نوعِ تکراری فقط یک بار ساخته می‌شود */
final class TreeTypeFactory
{
    /** @var array<string, TreeType> */
    private array $cache = [];

    public function get(string $name, string $color, string $texture): TreeType
    {
        return $this->cache[$name] ??= new TreeType($name, $color, $texture);
    }

    public function uniqueCount(): int
    {
        return count($this->cache);
    }
}

// ---- حالتِ یکتا: فقط مختصات؛ خودِ درخت چیزی از «چطور رسم شود» نمی‌داند ----
$factory = new TreeTypeFactory();
$trees = [
    ['x' => 10, 'y' => 20, 'type' => $factory->get('بلوط', 'سبز تیره', 'زبر')],
    ['x' => 55, 'y' => 12, 'type' => $factory->get('بلوط', 'سبز تیره', 'زبر')],   // همان شیء قبلی!
    ['x' => 30, 'y' => 40, 'type' => $factory->get('سرو', 'سبز روشن', 'باریک')],
    ['x' => 70, 'y' => 85, 'type' => $factory->get('سرو', 'سبز روشن', 'باریک')],  // همان شیء قبلی!
    ['x' => 90, 'y' => 5, 'type' => $factory->get('چنار', 'زرد', 'پهن')],
];

foreach ($trees as $tree) {
    echo $tree['type']->draw($tree['x'], $tree['y']), PHP_EOL;
}

echo PHP_EOL, '۵ درخت روی بوم — ولی فقط ', $factory->uniqueCount(), ' شیءِ TreeType در حافظه:', PHP_EOL;
echo '🌳 نام و رنگ و بافت به‌ازای «نوع» ساخته می‌شود، نه به‌ازای «درخت».', PHP_EOL;
