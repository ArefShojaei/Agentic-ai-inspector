<?php
// درس ۲: متغیرها، انواع، عملگرها و مقایسه‌ی strict
// اجرا: php examples/02_variables.php

$name = "سارا";        // string
$age = 25;             // int
$price = 19.99;        // float
$active = true;        // bool
$nothing = null;       // null
$items = [1, 2, 3];    // array

echo gettype($age), "\n";          // integer
var_dump($price, $nothing);

// ---------- عملگرها ----------
echo 7 % 3, " ", 2 ** 10, "\n";            // 1 1024
echo 10 <=> 5, " ", 5 <=> 5, "\n";        // 1 0  (spaceship)
$x = 10; $x **= 2; echo $x, "\n";           // 100
echo "شرط کوتاه: ", $active ? "فعال" : "غیرفعال", "\n";
echo "null coalescing: ", $undefined ?? "پیش‌فرض", "\n";

// ---------- == در برابر === ----------
var_dump(0 == "");      // true  ⚠️ type juggling
var_dump(0 === "");     // false ✅ همیشه ===
var_dump("5" + 3);      // 8 — تبدیل خودکار رشته‌ی عددی
var_dump("abc" == 0);   // false در PHP8 (قبلاً true بود!)

// ---------- تبدیل نوع ----------
echo (int) "42abc", " ", (float) "3.14", " ", (string) 99, "\n";

// ---------- ثابت‌ها ----------
const APP = "MiniFW-PHP";
define("VERSION", "1.0");
echo APP, " v", VERSION, "\n";
