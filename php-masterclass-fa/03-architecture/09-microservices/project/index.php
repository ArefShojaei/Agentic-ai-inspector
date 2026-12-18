<?php

declare(strict_types=1);

/**
 * نقطه‌ی ورود مبحث میکروسرویس.
 * چون این معماری ذاتا چند-پروسه‌ای است، سناریوی کامل در demo.php است:
 * سرویس‌ها را بالا می‌آورد، درخواست‌های HTTP واقعی می‌زند و در پایان می‌بنددشان.
 */

echo '══════════════════════════════════════════════════════' . PHP_EOL;
echo ' 🌐 ۹. میکروسرویس (Microservices)' . PHP_EOL;
echo '══════════════════════════════════════════════════════' . PHP_EOL;
echo 'این مبحث سه سرویس PHP دارد که واقعاً با HTTP با هم حرف می‌زنند:' . PHP_EOL;
echo '  • catalog_service.php  → صاحب کتاب‌ها، قیمت‌ها و موجودی' . PHP_EOL;
echo '  • order_service.php    → صاحب سفارش‌ها؛ برای رزرو با کاتالوگ HTTP می‌زند' . PHP_EOL;
echo '  • gateway.php          → دروازه‌ی API؛ نقطه‌ی ورود کلاینت‌ها' . PHP_EOL;
echo PHP_EOL;
echo 'اجرای خودکار دمو (سرویس‌ها را بالا و پایین می‌آورد):' . PHP_EOL;
echo '  php project/demo.php' . PHP_EOL;
echo PHP_EOL;
echo 'اجرای دستی در سه ترمینال جدا (برای تماشای زنده):' . PHP_EOL;
echo '  php -S 127.0.0.1:18001 project/catalog_service.php' . PHP_EOL;
echo '  CATALOG_URL=http://127.0.0.1:18001 php -S 127.0.0.1:18002 project/order_service.php' . PHP_EOL;
echo '  CATALOG_URL=http://127.0.0.1:18001 ORDERS_URL=http://127.0.0.1:18002 \\' . PHP_EOL
    . '    php -S 127.0.0.1:18003 project/gateway.php' . PHP_EOL;
echo PHP_EOL;

require __DIR__ . '/demo.php';
