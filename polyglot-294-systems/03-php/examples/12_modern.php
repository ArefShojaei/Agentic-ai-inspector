<?php
// درس ۱۲: PHP مدرن — enum، readonly، first-class callables
// اجرا: php examples/12_modern.php

// ---------- enum backed (PHP 8.1) ----------
enum Status: string
{
    case Draft = "draft";
    case Published = "published";
    case Archived = "archived";

    public function canRead(): bool
    {
        return $this === self::Published;
    }
}

$s = Status::from("published");
echo $s->name, " ", $s->value, " readable=", $s->canRead() ? "yes" : "no", "\n";
var_dump(Status::tryFrom("nope"));            // null — بدون خطا

// enum به‌جای رشته‌های جادویی در پروژه:
function color(Status $st): string
{
    return match ($st) {
        Status::Draft      => "خاکستری",
        Status::Published  => "سبز",
        Status::Archived   => "زرد",
    };
}
echo color(Status::Draft), "\n";

// ---------- readonly class (PHP 8.2) ----------
final class Money
{
    public function __construct(
        public readonly int $amount,
        public readonly string $unit = "IRR",
    ) {}

    public function add(Money $other): static            // static return type
    {
        return new static($this->amount + $other->amount, $this->unit);
    }
}
$a = new Money(1000);
$b = new Money(2500);
echo $a->add($b)->amount, " ", $a->add($b)->unit, "\n";

// ---------- constructor در property hooks سبک DTO ----------
final class Point
{
    public function __construct(
        public float $x = 0.0,
        public float $y = 0.0,
    ) {}
    public function distance(Point $o): float
    {
        return hypot($o->x - $this->x, $o->y - $this->y);
    }
}
echo (new Point(0, 0))->distance(new Point(3, 4)), "\n";   // 5

// ---------- spread در آرایه‌ها + keys ----------
$merged = [...["a" => 1], ...["b" => 2]];
print_r($merged);
