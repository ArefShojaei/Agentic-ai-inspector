<?php

declare(strict_types=1);

/**
 * هسته ۷ — Design Patterns: اجرای دمو
 * اجرا:  php demo.php
 */

require __DIR__ . '/src/Singleton.php';
require __DIR__ . '/src/Factory.php';
require __DIR__ . '/src/Strategy.php';
require __DIR__ . '/src/Observer.php';
require __DIR__ . '/src/Decorator.php';
require __DIR__ . '/src/Facade.php';

use Cores\Patterns\Behavioral\{
    EventDispatcher, ExpressStrategy, NotifyWarehouseListener,
    OrderPlaced, PickupStrategy, PostStrategy, SendInvoiceListener, ShipmentCalculator,
};
use Cores\Patterns\Creational\{Logger, PaymentManager};
use Cores\Patterns\Structural\{CachedProductRepository, CartFacade, InMemoryProductRepository};

echo '== 1) Singleton — Logger ==';
echo PHP_EOL;

$a = Logger::instance();
$b = Logger::instance();
$a->log('info', 'برنامهٔ دمو بوت شد');

printf('  یک نمونه؟ %s | لاگ‌ها: %s%s', $a === $b ? 'بله' : 'نه', implode(' | ', $a->logs()), PHP_EOL);

echo PHP_EOL . '== 2) Factory/Manager — PaymentManager ==' . PHP_EOL;

$payments = new PaymentManager(['default' => 'zarinpal']);

$receipt = $payments->driver()->charge(490_000_0, '6037-9912-3456-7890');
printf('  درگاه پیش‌فرض: %s → ref=%s%s', $receipt['driver'], $receipt['ref'], PHP_EOL);

$receipt = $payments->driver('stripe')->charge(2_000_000, '4242-4242-4242-4242');
printf('  درگاه stripe:  ref=%s (پان فقط ۴ رقم آخر: %s)%s', $receipt['ref'], $receipt['pan'], PHP_EOL);

echo PHP_EOL . '== 3) Strategy — محاسبهٔ ارسال ==' . PHP_EOL;

$calculator = new ShipmentCalculator(new PostStrategy());

foreach ([new PostStrategy(), new ExpressStrategy(), new PickupStrategy()] as $strategy) {
    $quote = $calculator->withStrategy($strategy)->quote(1_800);
    printf('  %-16s → %s | هزینه: %d ریال%s',
        $strategy::class . '،', $quote['eta'], $quote['cost'], PHP_EOL);
}

echo PHP_EOL . '== 4) Observer — EventDispatcher ==' . PHP_EOL;

$events = new EventDispatcher();
$events->listen(OrderPlaced::class, new SendInvoiceListener());
$events->listen(OrderPlaced::class, new NotifyWarehouseListener());

$called = $events->dispatch(new OrderPlaced(orderId: '1001', total: 490_000_0));
printf('  dispatch → %d شنونده اجرا شد%s', $called, PHP_EOL);

echo PHP_EOL . '== 5) Decorator — کش دور Repository ==' . PHP_EOL;

$cached = new CachedProductRepository(new InMemoryProductRepository());

$first  = $cached->all();   // واقعاً از inner
$second = $cached->all();   // از کش
$third  = $cached->all();   // باز از کش (TTL هنوز زنده است)

printf('  ۳ بار all() → کش موفق: %d بار (فقط اولی به زیرساخت رفت)%s', $cached->hits(), PHP_EOL);

echo PHP_EOL . '== 6) Facade — CartFacade::add() ==';
echo PHP_EOL;

CartFacade::add('kb-01');
CartFacade::add('kb-01');
CartFacade::add('ms-02', qty: 2);

printf('  جمع سبد از روی Facade: %d عدد%s', CartFacade::totalQuantity(), PHP_EOL);

// تست‌پذیری فساد: swap نمونهٔ واقعی را عوض می‌کند — همان کار mockery در لاراول
$fake = new class () {
    public function totalQuantity(): int
    {
        return 999;   // مقدار ساختگی تست
    }
};
CartFacade::swap($fake);
printf('  بعد از swap (شبیه mock): %d%s', CartFacade::totalQuantity(), PHP_EOL);
