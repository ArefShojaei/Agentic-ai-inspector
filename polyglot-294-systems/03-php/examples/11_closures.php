<?php
// درس ۱۱: Closure — use by-ref/by-value و کاربردها
// اجرا: php examples/11_closures.php

// ---------- کارخانه (مثل JS) ----------
function counter(): Closure
{
    $count = 0;
    return function () use (&$count): int {     // & یعنی by-reference
        return ++$count;
    };
}
$next = counter();
echo $next(), $next(), $next(), "\n";           // 123

// ---------- by-value (پیش‌فرض) ----------
$rate = 0.09;
$taxFn = function (float $p) use ($rate): float { return $p * $rate; };
$rate = 0.2;                                    // تأثیری ندارد — کپی گرفته شد
echo $taxFn(100.0), "\n";                       // 9

// arrow fn — use خودکار by-value:
$rate = 0.09;
$taxArrow = fn(float $p): float => $p * $rate;
echo $taxArrow(100.0), "\n";                    // 9

// ---------- Closure به‌عنوان آرگومان/خروجی ----------
function apply(callable $fn, mixed $value): mixed { return $fn($value); }
echo apply(fn ($x) => $x * $x, 6), "\n";        // 36

// ---------- Closure::bind / bindTo — تغییر $this (پیشرفته) ----------
class Counter2 { private int $n = 0; public function n(): int { return $this->n; } }
$inc = function () { $this->n++; };
$c = new Counter2();
$inc->call($c);                                  // PHP8: call
$inc->call($c);
echo $c->n(), "\n";                              // 2

// کاربرد در فریم‌ورک: هر route handler و middleware یک Closure است:
$routes = [];
$routes["GET /users"] = fn () => ["لیست کاربران"];
echo $routes["GET /users"]()[0], "\n";
