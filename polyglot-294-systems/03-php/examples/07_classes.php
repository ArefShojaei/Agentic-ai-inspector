<?php
// درس ۷: کلاس‌ها — constructor promotion، static، readonly
// اجرا: php examples/07_classes.php

class Article
{
    public function __construct(
        private string $title,                 // promotion — property + assign هم‌زمان
        private int $views = 0,
        public readonly string $createdAt = "now",  // readonly (8.1)
    ) {}

    public function read(): int
    {
        return ++$this->views;
    }

    public function getTitle(): string { return $this->title; }
    public function getViews(): int { return $this->views; }

    public static function compare(Article $a, Article $b): int
    {
        return $b->getViews() <=> $a->getViews();       // static method
    }
}

$art = new Article("آموزش PHP", views: 0);
$art->read(); $art->read();
echo $art->getTitle(), " — ", $art->getViews(), " بازدید\n";

$other = new Article("آموزش Go");
$other->read();
$sorted = [$art, $other];
usort($sorted, [Article::class, 'compare']);             // callable از کلاس
foreach ($sorted as $a) echo $a->getTitle(), "\n";

// ::class — FQCN بدون رشته:
echo Article::class, "\n";
// echo $art->createdAt;   // فقط خواندنی
var_dump($art instanceof Article);

// typed property خطای تایپ را در زمان انتساب گیر می‌کند:
class Box {
    public int $count = 0;
}
$box = new Box();
try {
    $box->count = "not-a-number";     // TypeError
} catch (TypeError $e) {
    echo "TypeError گرفته شد (روی message بگذاریم): ", get_class($e), "\n";
}
