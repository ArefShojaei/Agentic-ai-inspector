<?php

declare(strict_types=1);

require_once __DIR__ . '/PaymentGateway.php';
require_once __DIR__ . '/PaymentResult.php';
require_once __DIR__ . '/SadadLegacySdk.php';

/**
 * هم‌سازِ سداد: SDK قدیمی را به قرارداد واحد ترجمه می‌کند.
 * سه ترجمه اینجا انجام می‌شود:
 *   ریال → تومان،  آرایه‌ی خام → PaymentResult،  reverseTransaction → refund
 */
final class SadadAdapter implements PaymentGateway
{
    private const int RIAL_PER_TOMAN = 10;

    public function __construct(private readonly SadadLegacySdk $sdk)
    {
    }

    public function charge(int $amountRial, string $description): PaymentResult
    {
        // مشتری «ریال» داده؛ SDK قدیمی «تومان» می‌خواهد — تبدیل واحد
        $response = $this->sdk->startPayment(
            intdiv($amountRial, self::RIAL_PER_TOMAN),
            '09120000000', // SDK شماره موبایل می‌خواهد؛ برای ما جزئیات فنی است
        );

        if ($response['res'] !== 0) {
            return new PaymentResult(false, '', 'خطای درگاه سداد: کد ' . $response['res']);
        }

        return new PaymentResult(true, (string) $response['token'], 'پرداخت از طریق سداد انجام شد');
    }

    public function refund(string $referenceId): PaymentResult
    {
        $code = $this->sdk->reverseTransaction($referenceId);

        return $code === 200
            ? new PaymentResult(true, $referenceId, 'ابطال تراکنش سداد ثبت شد')
            : new PaymentResult(false, $referenceId, 'ابطال سداد ناموفق: کد ' . $code);
    }

    public function name(): string
    {
        return 'سداد';
    }
}
