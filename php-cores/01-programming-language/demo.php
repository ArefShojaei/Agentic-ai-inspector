<?php

declare(strict_types=1);

/**
 * هسته ۱ — Programming Language: اجرای دمو
 * اجرا:  php demo.php
 */

require __DIR__ . '/src/Enums.php';
require __DIR__ . '/src/ValueObjects.php';
require __DIR__ . '/src/Dto.php';

use Cores\Language\{Currency, Money, Role, OrderStatus, CreateUserDto, AttributeValidator};

echo '== 1) Enums: ماشین وضعیت سفارش ==' . PHP_EOL;

$pending = OrderStatus::Pending;
var_dump(
    $pending->label(),                       // «در انتظار پرداخت»
    $pending->canTransitionTo(OrderStatus::Paid),      // true
    $pending->canTransitionTo(OrderStatus::Shipped),   // false — پرش از مرحله ممنوع
    OrderStatus::from('paid'),                // واکشی از مقدار خام DB
    OrderStatus::tryFromOrNull('xx'),         // null بدون Exception
    OrderStatus::MAX_TRANSITIONS_PER_DAY,    // ثابت تایپ‌دار (PHP 8.3)
);

echo PHP_EOL . '== 2) readonly ValueObject: Money ==' . PHP_EOL;

$price  = Money::fromToman(250_000);          // عدد با جداکننده‌ی زیرخط
$extra  = new Money(500_000_0, Currency::IRR);
$total  = $price->add($extra->multiply(2));

echo 'جمع فاکتور: ' . $total . PHP_EOL;       // __toString → format()

try {
    $price->add(new Money(100, Currency::USD)); // باید خطای عدم تطابق ارز بدهد
} catch (InvalidArgumentException $e) {
    echo 'خطای انتظارشده: ' . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL . '== 3) Role enum با منطق دسترسی ==' . PHP_EOL;
var_dump(Role::Customer->can('pay'), Role::Guest->can('pay'));

echo PHP_EOL . '== 4) DTO + تایید اعتبار با Attribute ==' . PHP_EOL;

$dto = CreateUserDto::fromArray([
    'username' => 'ali_dev',
    'email'    => 'ali@example.com',
    'password' => 's3cr3t-pass-2024',
    'role'     => 'customer',
]);

var_dump(AttributeValidator::validate($dto));  // [] → معتبر

$bad = CreateUserDto::fromArray([
    'username' => 'A',                        // کوتاه و با حروف بزرگ — نقض هر دو قاعده
    'email'    => 'not-an-email',
    'password' => '123',
]);

print_r(AttributeValidator::validate($bad));  // لیست خطاها به فارسی

echo PHP_EOL . '== 5) ابزارهای PHP 8.3 ==' . PHP_EOL;
var_dump(json_validate('{"ok":true}'));       // json_validate (8.3): true
var_dump(json_validate('{bad json}'));        // false — بدون Exception

// First-class callable: تبدیل متد به Closure با سینتکس (...)
$formatter = $total->format(...);
echo 'فراخوانی Closure ساخته‌شده: ' . $formatter() . PHP_EOL;
