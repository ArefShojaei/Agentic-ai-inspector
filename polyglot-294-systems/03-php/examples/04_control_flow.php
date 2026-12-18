<?php
// درس ۴: شرط، match، حلقه‌ها
// اجرا: php examples/04_control_flow.php

$age = 20;

if ($age >= 18) {
    echo "بزرگسال\n";
} elseif ($age >= 13) {
    echo "نوجوان\n";
} else {
    echo "کودک\n";
}

// match — نسخه‌ی مدرن switch (PHP 8) — expression است:
$type = match (true) {
    $age >= 65 => "بازنشسته",
    $age >= 18 => "بزرگسال",
    default    => "نوجوان",
};
echo $type, "\n";

// switch کلاسیک:
switch ($age <=> 20) {
    case -1: echo "کمتر از ۲۰\n"; break;
    case 0:  echo "بیست\n"; break;
    case 1:  echo "بیشتر از ۲۰\n"; break;
}

// for:
for ($i = 0; $i < 3; $i++) echo $i, " ";
echo "\n";

// foreach — اصلی‌ترین حلقه‌ی PHP:
$user = ["name" => "سارا", "role" => "admin", "id" => 1];
foreach ($user as $key => $value) {
    echo "$key = $value; ";
}
echo "\n";

foreach ($user as $k => $v):        // alternative syntax
    echo strtoupper($k), " ";
endforeach;
echo "\n";

// while / do-while:
$n = 3;
while ($n--) echo $n, " ";
echo "\n";

// break/continue با سطح:
foreach ([1, 2, 3] as $a) {
    foreach ([10, 20] as $b) {
        if ($b == 10) continue 1;
        if ($a == 2) break 2;
        echo "$a:$b ";
    }
}
echo "\n";
