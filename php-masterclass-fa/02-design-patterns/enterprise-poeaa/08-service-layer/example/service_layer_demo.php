<?php

declare(strict_types=1);

/**
 * دموی مینیمال Service Layer — همه‌چیز در یک فایل.
 * سرویس use-case را هماهنگ می‌کند؛ مصرف‌کننده (CLI/Controller/API) فقط صدا می‌زند.
 */

/** ریپازیتوری درون‌حافظه‌ی اشتراک‌ها */
final class SubscriptionRepository
{
    /** @var array<int, string> شناسه → ایمیل مشترک */
    private array $rows = [];
    private int $nextId = 1;

    public function add(string $email): int
    {
        $id = $this->nextId++;
        $this->rows[$id] = $email;

        return $id;
    }

    public function emailExists(string $email): bool
    {
        return in_array($email, $this->rows, true);
    }

    public function count(): int
    {
        return count($this->rows);
    }
}

/** سرویس: use-case «عضویت در خبرنامه» */
final class NewsletterService
{
    public function __construct(
        private readonly SubscriptionRepository $subscriptions,
    ) {
    }

    /** هماهنگی: اعتبارسنجی + بررسی تکراری + ثبت */
    public function subscribe(string $email): int
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('ایمیل نامعتبر است.');
        }
        if ($this->subscriptions->emailExists($email)) {
            throw new DomainException('این ایمیل قبلاً عضو شده است.');
        }

        return $this->subscriptions->add($email);
    }
}

// ----- اجرای دمو (مصرف‌کننده: CLI) -----
$service = new NewsletterService(new SubscriptionRepository());

echo 'عضو ۱: ' . $service->subscribe('sara@example.com') . "\n";
echo 'عضو ۲: ' . $service->subscribe('reza@example.com') . "\n";

try {
    $service->subscribe('sara@example.com'); // تکراری
} catch (DomainException $e) {
    echo 'خطا: ' . $e->getMessage() . "\n";
}

echo 'تعداد اعضا: ' . $service->subscribe('mina@example.com') . "\n";
