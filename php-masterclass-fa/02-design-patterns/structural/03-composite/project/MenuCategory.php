<?php

declare(strict_types=1);

require_once __DIR__ . '/MenuComponent.php';

/**
 * شاخه (Composite): دسته‌بندی منو که خودش می‌تواند شامل غذا و دسته‌های دیگر باشد.
 * برای کد مشتری، دقیقاً مثل یک Dish رفتار می‌کند — این جانِ الگوست.
 */
final class MenuCategory implements MenuComponent
{
    /** @var array<int, MenuComponent> */
    private array $children = [];

    public function __construct(private readonly string $name)
    {
    }

    public function add(MenuComponent $component): self
    {
        $this->children[] = $component;

        return $this;
    }

    public function name(): string
    {
        return $this->name;
    }

    /** قیمت دسته = جمع قیمت بچه‌ها؛ هر بچه خودش می‌داند قیمتش چیست */
    public function price(): int
    {
        $total = 0;

        foreach ($this->children as $child) {
            $total += $child->price();
        }

        return $total;
    }

    public function isLeaf(): bool
    {
        return false;
    }

    public function render(int $depth = 0): string
    {
        $lines = [sprintf('%s[ %s ]', str_repeat('  ', $depth), $this->name)];

        foreach ($this->children as $child) {
            $lines[] = $child->render($depth + 1); // recursion: برگ یا شاخه، فرقی ندارد
        }

        return implode(PHP_EOL, $lines);
    }
}
