<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Composite (ترکیبی)
 * برگ و شاخه هر دو یک اینترفیس دارند؛ مشتری برایشان فرقی قائل نیست.
 * اجرا: php example/composite.php
 */

interface Node
{
    public function name(): string;

    /** اندازه = برای برگ خودش، برای شاخه جمع بچه‌ها */
    public function size(): int;
}

/** برگ (Leaf) */
final class File implements Node
{
    public function __construct(
        private readonly string $name,
        private readonly int $size,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function size(): int
    {
        return $this->size;
    }
}

/** شاخه (Composite) */
final class Folder implements Node
{
    /** @var array<int, Node> */
    private array $children = [];

    public function __construct(private readonly string $name)
    {
    }

    public function add(Node $node): void
    {
        $this->children[] = $node;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function size(): int
    {
        $total = 0;

        foreach ($this->children as $child) {
            $total += $child->size(); // فرقی نمی‌کند بچه، برگ باشد یا پوشه دیگر!
        }

        return $total;
    }
}

// ---- ساخت درخت: پوشه‌ای تودرتو ----
$root = new Folder('پروژه');
$src = new Folder('src');
$src->add(new File('index.php', 3_200));
$src->add(new File('Router.php', 1_400));
$docs = new Folder('docs');
$docs->add(new File('README.md', 5_100));
$root->add($src);
$root->add($docs);
$root->add(new File('composer.json', 800));

echo 'اندازه‌ی src = ', $src->size(), ' بایت', PHP_EOL;
echo 'اندازه‌ی docs = ', $docs->size(), ' بایت', PHP_EOL;
echo 'اندازه‌ی کل پروژه = ', $root->size(), ' بایت (خودِ پوشه کد ندارد؛ فقط جمع بچه‌هایش است)', PHP_EOL;
