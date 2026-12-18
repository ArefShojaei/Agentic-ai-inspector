<?php

declare(strict_types=1);

// ✅ کد تمیز: همان دامنه‌ی bad.php، اما با کلاس‌های کوچک و منسجم:
// هر کلاس یک مفهوم، هر متد یک مسئولیت، داده‌ها readonly و پراکنده نیستند.

// ✅ enum به‌جای ثابت‌های پراکنده‌ی TYPE_A/TYPE_B — حالت‌های مجاز تایپ‌سیف می‌شوند
enum OrderType: string
{
    case Domestic = 'domestic';
    case International = 'international';

    public function surchargeRate(): float
    {
        // ✅ رفتارِ هر حالت کنارِ همان حالت — نه if/elseif پخش‌شده در God-class
        return match ($this) {
            self::Domestic => 0.10,
            self::International => 0.15,
        };
    }
}

// ✅ Value Object کوچک و immutable: فقط داده‌ی معنادار آدرس
final class Address
{
    public function __construct(
        public readonly string $city,
        public readonly string $street,
    ) {
    }
}

// ✅ کلاس کوچک و منسجم: مشتری فقط «خودش» را می‌داند
final class Customer
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly Address $address,
    ) {
    }

    // ✅ فاعل-فعل: Customer خودش می‌داند شهرش چیست؛ نه اینکه دیگران به address او نفوذ کنند
    public function livesIn(string $city): bool
    {
        return $this->address->city === $city;
    }
}

// ✅ فاعل-فعل واقعی: Order::place، نه OrderManager::doStuff
final class Order
{
    private const LARGE_ORDER_DISCOUNT = 50_000;
    private const LARGE_ORDER_THRESHOLD = 1_000_000;

    public function __construct(
        public readonly int $id,
        public readonly Customer $customer,
        public readonly OrderType $type,
        public readonly int $amount,
    ) {
    }

    // ✅ Law of Demeter: به‌جای $order->getCustomer()->getAddress()->getCity()
    // سفارش خودش این سؤال را از دوستش (مشتری) می‌پرسد و جوابِ نهایی را می‌دهد
    public function shippingCity(): string
    {
        return $this->customer->address->city;
    }

    public function totalWithSurcharge(): int
    {
        return (int) round($this->amount * (1 + $this->type->surchargeRate()));
    }

    public function isLarge(): bool
    {
        return $this->amount > self::LARGE_ORDER_THRESHOLD;
    }

    public function netAmount(): int
    {
        $total = $this->totalWithSurcharge();
        return $this->isLarge() ? $total - self::LARGE_ORDER_DISCOUNT : $total;
    }
}

// ✅ انسجام: این کلاس فقط درباره‌ی «پیکربندی گزارش» است، نه سفارش
final class OrderReport
{
    public function render(Order $order): string
    {
        return sprintf(
            'سفارش %d برای %s | نوع: %s | مقصد: %s | مبلغ نهایی: %s تومان%s',
            $order->id,
            $order->customer->name,
            $this->typeLabel($order->type),
            $order->shippingCity(),
            number_format($order->netAmount()),
            $order->isLarge() ? ' (شامل تخفیف سفارش بزرگ)' : ''
        );
    }

    private function typeLabel(OrderType $type): string
    {
        return match ($type) {
            OrderType::Domestic => 'داخلی',
            OrderType::International => 'بین‌المللی',
        };
    }
}

// ✅ Composition: گزارش‌ساز «دارد» (has-a) نه «وارث است» (is-a)؛ وابستگی از بیرون تزریق می‌شود
$customers = [
    1 => new Customer(1, 'علی رضایی', new Address('تهران', 'ولیعصر')),
    2 => new Customer(2, 'مریم احمدی', new Address('شیراز', 'زند')),
];

$orders = [
    new Order(501, $customers[1], OrderType::Domestic, 800_000),
    new Order(502, $customers[2], OrderType::International, 2_500_000),
];

$report = new OrderReport();
echo "گزارش سفارش‌ها (کلاس‌های کوچک و منسجم):" . PHP_EOL;
echo str_repeat('=', 72) . PHP_EOL;
foreach ($orders as $order) {
    echo '  ' . $report->render($order) . PHP_EOL;
}

echo str_repeat('=', 72) . PHP_EOL;
echo 'آیا سفارش ۵۰۱ به تهران می‌رود؟ ' . ($orders[0]->shippingCity() === 'تهران' ? 'بله' : 'خیر') . PHP_EOL;
echo 'آیا مشتری سفارش ۵۰۲ در تهران است؟ ' . ($customers[2]->livesIn('تهران') ? 'بله' : 'خیر') . PHP_EOL;
