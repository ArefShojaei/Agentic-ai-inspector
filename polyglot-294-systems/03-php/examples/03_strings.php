<?php
// درس ۳: رشته‌ها — توابع اصلی و heredoc
// اجرا: php examples/03_strings.php

$s = "Hello World";

echo strtoupper($s), "\n";                     // HELLO WORLD
echo ucfirst("hello"), "\n";                   // Hello
echo strlen($s), "\n";                         // 11 — بایت
echo mb_strlen("سلام دنیا"), "\n";            // 9 — کاراکتر (multibyte)
echo strrev($s), "\n";
echo substr($s, 0, 5), "\n";                   // Hello
echo str_replace("World", "دنیا", $s), "\n";
echo str_contains($s, "World") ? "has\n" : "no\n";      // PHP 8
echo str_starts_with($s, "Hel") ? "yes\n" : "no\n";     // PHP 8
echo strpos($s, "World") !== false ? "found\n" : "no\n";

// ---------- printf family ----------
printf("%s دارای %d آیتم است\n", "سبد خرید", 3);
echo sprintf("%.2f IRR\n", 1234.567);

// explode / implode:
$parts = explode(",", "a,b,c");
print_r($parts);
echo implode(" - ", $parts), "\n";

// trim family:
echo "[", trim("  pad  "), "]\n";
echo "[", ltrim("xxaxx", "x"), "]\n";

// heredoc (متغیرها expand می‌شوند) و nowdoc (نه):
$user = "مینا";
$text = <<<TXT
سلام $user
این heredoc است.
TXT;
echo $text, "\n";

$raw = <<<'RAW'
در nowdoc، $user دست‌نخورده می‌ماند.
RAW;
echo $raw, "\n";
