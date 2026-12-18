<?php
// درس ۵: توابع — type declarations، named args، variadic
// اجرا: php examples/05_functions.php

function add(int $a, int $b): int
{
    return $a + $b;
}
echo add(2, 3), "\n";

// nullable / union types:
function findUser(?int $id): ?string
{
    return $id === null ? null : "user-$id";
}
echo findUser(7) ?? "not found", "\n";

function process(int|string $input): string
{
    return is_int($input) ? "int:$input" : "str:$input";
}
echo process(5), " ", process("x"), "\n";

// مقادیر پیش‌فرض + named arguments (PHP 8):
function paginate(int $page = 1, int $perPage = 10): array
{
    return ["page" => $page, "perPage" => $perPage];
}
print_r(paginate(perPage: 25));              // فقط perPage را دادیم

// variadic + spread:
function sum(int ...$nums): int { return array_sum($nums); }
echo sum(1, 2, 3, 4), "\n";
echo sum(...[5, 6]), "\n";                   // unpack آرایه

// by-reference:
function bump(int &$n): void { $n++; }
$c = 5; bump($c); echo $c, "\n";              // 6

// متغیر تابع و first-class callable (PHP 8.1):
$fn = strlen(...);            // callable سینتکس جدید
echo $fn("hello"), "\n";

// pure function با arrow fn (PHP 8):
$tax = 0.09;
$withTax = fn(float $p): float => $p * (1 + $tax);
echo $withTax(100.0), "\n";
