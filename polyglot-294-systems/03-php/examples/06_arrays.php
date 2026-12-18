<?php
// درس ۶: آرایه‌ها — قلب PHP (ordered map)
// اجرا: php examples/06_arrays.php

$list = [10, 20, 30];
$map = ["name" => "سارا", "role" => "editor", "id" => 2];

echo $map["name"], "\n";
echo count($list), "\n";

// ---------- اضافه/حذف ----------
$list[] = 40;                       // push
array_push($list, 50);
array_pop($list);                   // pop آخر
array_shift($list);                 // حذف اول
array_unshift($list, 5);
print_r($list);

// ---------- destructuring ----------
[$a, $b] = [1, 2];
["name" => $n] = $map;
echo "$a $b $n\n";

// ---------- جستجو ----------
var_dump(in_array(20, $list));
echo array_search(30, $list), "\n";
echo $map["role"] ?? "بدون نقش", "\n";

// ---------- map/filter/reduce ----------
$doubled = array_map(fn($x) => $x * 2, $list);
print_r($doubled);

$big = array_filter($list, fn($x) => $x > 15);
print_r($big);

$total = array_reduce($list, fn($carry, $x) => $carry + $x, 0);
echo "total: $total\n";

// ---------- مرتب‌سازی ----------
$nums = [5, 3, 8, 1];
sort($nums);                                   // خودش را تغییر می‌دهد
print_r($nums);

$users = [
    ["name" => "علی", "age" => 30],
    ["name" => "سارا", "age" => 25],
];
usort($users, fn($u1, $u2) => $u1["age"] <=> $u2["age"]);
print_r(array_column($users, "name"));          // ستون‌گیری

// آرایه‌های ترکیبی — دقیقاً ساختار DB rows:
$articles = [
    ["id" => 1, "title" => "PHP", "category" => "backend"],
    ["id" => 2, "title" => "CSS", "category" => "frontend"],
];
$backend = array_filter($articles, fn($a) => $a["category"] === "backend");
print_r(array_column($backend, "title"));
