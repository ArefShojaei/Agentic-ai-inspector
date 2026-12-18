<?php

declare(strict_types=1);

/**
 * نقطه‌ی ورود — ریشه‌ی ترکیب (Composition Root).
 * تنها جایی از پروژه که لایه‌های معماری را به هم می‌دوزد:
 * آداپتورها را می‌سازد، به پورت‌ها وصل می‌کند و UseCase را به آداپتور وب تزریق می‌کند.
 */

require_once __DIR__ . '/bootstrap.php';

use Shop\Adapters\In\Web\OrderController;
use Shop\Adapters\Out\Notification\ConsoleNotificationService;
use Shop\Adapters\Out\Notification\SmsNotificationService;
use Shop\Adapters\Out\Persistence\InMemoryBookRepository;
use Shop\Adapters\Out\Payment\SimulatedPaymentGateway;
use Shop\Entities\Book;
use Shop\UseCases\PlaceOrderUseCase;

echo '══════════════════════════════════════════════════════' . PHP_EOL;
echo ' 🧼 فروشگاه کتاب با Clean Architecture (Entities → UseCases → Adapters)' . PHP_EOL;
echo '══════════════════════════════════════════════════════' . PHP_EOL;

// ════════ سیم‌کشی: آداپتور خروجی → پورت‌های خروجی، UseCase → آداپتور ورودی ════════
$catalog = new InMemoryBookRepository(
    new Book(1, 'Clean Architecture', 'Robert C. Martin', 620_000, 2),
    new Book(2, 'PHP Objects, Patterns, and Practice', 'Matt Zandstra', 480_000, 5),
    new Book(3, 'Domain-Driven Design', 'Eric Evans', 750_000, 1),
);

$useCase = new PlaceOrderUseCase(
    books: $catalog,                                  // BookRepository ← InMemoryBookRepository
    payments: new SimulatedPaymentGateway(),          // PaymentGateway ← SimulatedPaymentGateway
    notifier: new ConsoleNotificationService(),      // NotificationService ← ConsoleNotificationService
);
$web = new OrderController($useCase);                 // آداپتور ورودی وب

$printCatalog = static function () use ($catalog): void {
    echo '📚 کاتالوگ:' . PHP_EOL;
    foreach ($catalog->all() as $book) {
        echo "   {$book->id}. {$book->title} ({$book->formattedPrice()}) — موجودی: {$book->stock()}" . PHP_EOL;
    }
};

// ════════ پرده‌ی ۱: سفارش موفق ════════
echo PHP_EOL . '── پرده‌ی ۱: سفارش موفق از طریق وب ' . str_repeat('─', 24) . PHP_EOL;
$printCatalog();
echo PHP_EOL . '→ POST /orders  { customer: «مهدی», items: { 1: 1, 2: 2 }, card: «6037-9911-2233» }' . PHP_EOL;
echo '↳ ' . $web->store([
    'customer' => 'مهدی',
    'items' => [1 => 1, 2 => 2],
    'card' => '6037-9911-2233',
]) . PHP_EOL;
$printCatalog();

// ════════ پرده‌ی ۲: پرداخت ناموفق ════════
echo PHP_EOL . '── پرده‌ی ۲: کارت نامعتبر (پایانش 0000) ' . str_repeat('─', 22) . PHP_EOL;
echo '→ POST /orders  { customer: «سارا», items: { 3: 1 }, card: «6219-0000-0000-0000» }' . PHP_EOL;
echo '↳ ' . $web->store([
    'customer' => 'سارا',
    'items' => [3 => 1],
    'card' => '6219-0000-0000-0000',
]) . PHP_EOL;

// ════════ پرده‌ی ۳: خطای دامنه → خطای HTTP ════════
echo PHP_EOL . '── پرده‌ی ۳: بیشتر از موجودی (خطای دامنه) ' . str_repeat('─', 18) . PHP_EOL;
echo '→ POST /orders  { customer: «مهدی», items: { 3: 5 }, card: «6037-9911-2233» }' . PHP_EOL;
echo '↳ ' . $web->store([
    'customer' => 'مهدی',
    'items' => [3 => 5],
    'card' => '6037-9911-2233',
]) . PHP_EOL;
echo '💡 دقت کنید: موجودیِ نمایش‌داده‌شده صفر است، چون رزروِ سفارشِ پرداخت‌ناموفقِ سارا هنوز آزاد نشده —' . PHP_EOL
    . '   جبران (compensation) همین رزرو، تمرین شماره‌ی ۲ همین مبحث است.' . PHP_EOL;

// ════════ پرده‌ی ۴: تعویض آداپتور اطلاع‌رسانی بدون لمس UseCase ════════
echo PHP_EOL . '── پرده‌ی ۴: تعویض آداپتور Notification (کنسول → SMS) ' . str_repeat('─', 6) . PHP_EOL;
echo '→ نمونه‌ی جدید UseCase با سیم‌کشی تازه ساخته می‌شود (پس شماره‌گذاری سفارش از ۱ شروع شد).' . PHP_EOL;
$smsUseCase = new PlaceOrderUseCase(
    books: $catalog,
    payments: new SimulatedPaymentGateway(),
    notifier: new SmsNotificationService(),   // فقط همین خط عوض شد؛ UseCase بی‌خبر
);
$smsWeb = new OrderController($smsUseCase);
echo '→ POST /orders  { customer: «لیلا», items: { 2: 1 }, card: «5859-8-8-8» }' . PHP_EOL;
echo '↳ ' . $smsWeb->store([
    'customer' => 'لیلا',
    'items' => [2 => 1],
    'card' => '5859-8-8-8',
]) . PHP_EOL;

// ════════ اثبات قاعده‌ی وابستگی ════════
echo PHP_EOL . '── اثبات قاعده‌ی وابستگی: use های فایل UseCase ' . str_repeat('─', 12) . PHP_EOL;
$source = file(__DIR__ . '/UseCases/PlaceOrderUseCase.php');
foreach ($source as $line) {
    if (str_starts_with(trim($line), 'use ')) {
        echo '   ' . trim($line, " \t\n\r;") . PHP_EOL;
    }
}
echo '✅ نتیجه: UseCase فقط به Entities و پورت‌های خودش وابسته است؛' . PHP_EOL
    . '   نه از Adapters خبری است، نه از وب و دیتابیس — وابستگی همیشه به سمت داخل است.' . PHP_EOL;
