<?php

declare(strict_types=1);

namespace Cores\Patterns\Creational;

/**
 * الگوی Factory + Manager — به سبک Illuminate\Support\Manager لاراول
 * (همان چیزی که CacheManager / LogManager را می‌سازد).
 *
 * «درگاه پرداخت» را از config تولید می‌کند؛ consumer فقط
 * با interface کار می‌کند و نامِ driver.
 */
interface PaymentGateway
{
    /** @return array<string,mixed> نتیجهٔ تراکنش */
    public function charge(int $cents, string $cardPan): array;
}

final class ZarinpalGateway implements PaymentGateway
{
    public function charge(int $cents, string $cardPan): array
    {
        return [
            'driver'  => 'zarinpal',
            'pan'     => substr($cardPan, -4),          // فقط ۴ رقم آخر — هرگز pan کامل لاگ/برگردون
            'amount'  => $cents,
            'ref'     => 'ZP-' . substr(md5((string) $cents), 0, 8),
        ];
    }
}

final class StripeGateway implements PaymentGateway
{
    public function charge(int $cents, string $cardPan): array
    {
        return [
            'driver'  => 'stripe',
            'pan'     => substr($cardPan, -4),
            'amount'  => $cents,
            'ref'     => 'pi_' . substr(sha1($cardPan), 0, 10),
        ];
    }
}

/**
 * PaymentManager — Factory هوشمند به سبک Manager لاراول:
 * driver پیش‌فرض از config، driver جدید = یک closure جدید.
 */
final class PaymentManager
{
    /** @var array<string, Closure(): PaymentGateway> */
    private array $drivers = [];

    private string $defaultDriver;

    /** @param array<string,mixed> $config شبیه config/services.php لاراول */
    public function __construct(array $config)
    {
        $this->defaultDriver = (string) ($config['default'] ?? 'zarinpal');

        // ثبت driverها — هر driver یک سازندهٔ Closure
        $this->drivers['zarinpal'] = fn (): PaymentGateway => new ZarinpalGateway();
        $this->drivers['stripe']   = fn (): PaymentGateway => new StripeGateway();
    }

    public function driver(?string $name = null): PaymentGateway
    {
        $name ??= $this->defaultDriver;

        if (!isset($this->drivers[$name])) {
            throw new \InvalidArgumentException("درگاه پرداخت «{$name}» ثبت نشده است");
        }

        return ($this->drivers[$name])();   // فراخوانی سازنده
    }

    /** ثبت driver دلخواه در زمان اجرا (اکستنشن‌پذیری) */
    public function extend(string $name, \Closure $factory): void
    {
        $this->drivers[$name] = $factory;
    }
}
