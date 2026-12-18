<?php

declare(strict_types=1);

// ✅ مدیریت خطای تمیز: خطاها بخشی از جریان‌اند، نه اتفاقاتی که باید پنهان شوند.
// قواعد: Exception دامنه‌ای، پیامِ با زمینه، گارد-کلاز، بلعیدن ممنوع، ?-> برای null،
// و Result-Object برای جریان‌های «موردانتظار» به‌جای پرتاب بی‌هدف.

// ✅ سلسله‌مراتب Exception های دامنه‌ای — به‌جای Exception خام و کد عددی
final class OrderNotFoundException extends RuntimeException
{
    public static function withId(int $orderId): self
    {
        // ✅ پیام خطای با زمینه: چه چیزی، با چه شناسه، چه چیزی شد
        return new self("سفارش شناسه‌ی {$orderId} پیدا نشد.");
    }
}

final class InvalidPaymentAmountException extends InvalidArgumentException
{
    public function __construct(public readonly int $expectedAmount, public readonly int $receivedAmount)
    {
        parent::__construct(
            "مبلغ پرداخت ({$receivedAmount} تومان) با مبلغ سفارش ({$expectedAmount} تومان) برابر نیست."
        );
    }
}

/** شبیه‌سازی مخزن سفارش‌ها — در پروژه‌ی واقعی: دیتابیس */
final class OrderRepository
{
    /** @var array<int, array{id: int, customerEmail: string, totalAmount: int, city: ?string}> */
    private array $orders = [
        101 => ['id' => 101, 'customerEmail' => 'ali@example.com', 'totalAmount' => 500_000, 'city' => 'تهران'],
        102 => ['id' => 102, 'customerEmail' => 'maryam@example.com', 'totalAmount' => 1_200_000, 'city' => null],
    ];

    /** @return array{id: int, customerEmail: string, totalAmount: int, city: ?string} */
    public function findById(int $orderId): array
    {
        // ✅ گارد-کلاز: خطا را همان‌جا پرتاب کن، نه این‌که null برگردانی تا بعداً منفجر شود
        if (!isset($this->orders[$orderId])) {
            throw OrderNotFoundException::withId($orderId);
        }
        return $this->orders[$orderId];
    }
}

// ✅ Result-Object برای جریانِ «موردانتظار»: ارسال ایمیل ممکن است منطقاً شکست بخورد؛
// این استثنا نیست، یک نتیجه است. (بحث منصفانه: بعضی‌ها همه‌جا Exception می‌اندازند؛
// برای مسیرهای قابل پیش‌بینی و پرتکرار، خروجیِ ساخت‌یافته خواناتر و قابل انشعاب است.)
final class EmailResult
{
    private function __construct(public readonly bool $sent, public readonly string $failureReason)
    {
    }

    public static function sent(): self
    {
        return new self(true, '');
    }

    public static function failed(string $reason): self
    {
        return new self(false, $reason);
    }
}

final class Mailer
{
    public function sendInvoiceTo(string $customerEmail, int $amount): EmailResult
    {
        // ✅ گارد-کلاز با پیام واضح — نه return -6
        if ($customerEmail === '') {
            return EmailResult::failed('نشانی ایمیل مشتری خالی است');
        }
        if ($amount <= 0) {
            return EmailResult::failed('مبلغ فاکتور باید مثبت باشد');
        }
        // شبیه‌سازی ارسال موفق
        return EmailResult::sent();
    }
}

final class PaymentGateway
{
    public function charge(int $orderId, int $amount, int $expectedAmount): string
    {
        // ✅ Exception برای «قاعده‌ی نقض‌شده» — اینجا تقلب یا باگ است، نتیجه‌ی عادی نه
        if ($amount !== $expectedAmount) {
            throw new InvalidPaymentAmountException($expectedAmount, $amount);
        }
        return 'TRX-' . $orderId . '-' . substr((string) (1000 + $amount % 9000), 0, 4);
    }
}

// ✅ نقطه‌ی مرزی: تنها جایی که Exception را می‌گیریم و به پیام کاربر تبدیل می‌کنیم
final class OrderService
{
    public function __construct(
        private readonly OrderRepository $repository,
        private readonly PaymentGateway $gateway,
        private readonly Mailer $mailer,
    ) {
    }

    public function checkout(int $orderId, int $paidAmount): string
    {
        $order = $this->repository->findById($orderId);   // ممکن است OrderNotFoundException بدهد
        $transactionId = $this->gateway->charge($orderId, $paidAmount, $order['totalAmount']);
        $emailResult = $this->mailer->sendInvoiceTo($order['customerEmail'], $order['totalAmount']);

        // ✅ null-safety با ?-> : اگر شهر ثبت نشده باشد، بدون if تودرتو پیام جایگزین بده
        $shippingCity = $order['city'] ?? 'نامشخص';
        $emailNote = $emailResult->sent
            ? 'ایمیل فاکتور ارسال شد'
            : 'ارسال ایمیل ناموفق بود: ' . $emailResult->failureReason;

        return sprintf(
            'سفارش %d تسویه شد | تراکنش: %s | ارسال به: %s | %s',
            $orderId,
            $transactionId,
            $shippingCity,
            $emailNote
        );
    }
}

// ✅ اجرای سناریو: هر سه مسیر — موفق، نتیجه‌ی ناموفق، استثنای دامنه‌ای
$service = new OrderService(new OrderRepository(), new PaymentGateway(), new Mailer());

echo "سناریوی ۱ — تسویه‌ی موفق با ایمیل:" . PHP_EOL;
echo '  ' . $service->checkout(101, 500_000) . PHP_EOL;

echo "سناریوی ۲ — سفارش بدون شهر ثبت‌شده (null-safety با ?->):" . PHP_EOL;
echo '  ' . $service->checkout(102, 1_200_000) . PHP_EOL;

echo "سناریوی ۳ — مبلغ نادرست، استثنای دامنه‌ای:" . PHP_EOL;
try {
    $service->checkout(101, 400_000);
} catch (InvalidPaymentAmountException $e) {
    echo '  [استثنا] ' . $e->getMessage() . PHP_EOL;
}

echo "سناریوی ۴ — سفارش ناموجود، استثنای دامنه‌ای در مرز:" . PHP_EOL;
try {
    $service->checkout(999, 100);
} catch (OrderNotFoundException $e) {
    echo '  [استثنا] ' . $e->getMessage() . PHP_EOL;
}
