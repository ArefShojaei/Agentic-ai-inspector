<?php
// درس ۱: اولین برنامه — echo و کامنت‌ها
// اجرا: php examples/01_hello.php

echo "سلام دنیا!\n";
echo "نسخه PHP: ", PHP_VERSION, "\n";      // چند آرگومان برای echo

// کامنت یک‌خطی با //
# کامنت یک‌خطی با # (سبک shell)
/* کامنت
   چندخطی */

// عملگر نقطه (.) برای اتصال رشته‌ها:
echo 'Concat: ' . 'abc' . "\n";

// PHP_EOL — پایانِ خط مستقل از ویندوز/لینوکس:
echo "خط اول" . PHP_EOL . "خط دوم" . PHP_EOL;

// print هم هست (تفاوت جزئی: print یک expression است)
print "این هم print\n";

// var_dump برای دیباگ:
var_dump(42, "متن", true);
