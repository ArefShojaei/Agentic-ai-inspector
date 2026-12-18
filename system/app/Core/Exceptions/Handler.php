<?php

/**
 * مدیر استثنا (Exception Handler)
 * ----------------------------------
 * نقطه‌ی مرکزی مدیریت خطاها. Application خطاهای گرفته‌شده را به این
 * کلاس می‌دهد و او تصمیم می‌گیرد چه پاسخی ساخته شود.
 *
 * مسئولیت‌ها:
 *   ۱) ثبت خطا در Logger (با سطح مناسب)
 *   ۲) ساخت Response کاربرپسند بر اساس نوع استثنا
 *   ۳) در حالت debug، جزئیات کامل (فایل/خط) هم نشان می‌دهد
 *
 * نکته‌ی SOLID:
 *   هندلر به AppException وابسته است نه به ۴۰۴/۴۲۲/... جدا جدا؛
 *   چون خودِ استثنا «کد وضعیت» را می‌داند (Single Source of Truth).
 */

declare(strict_types=1);

namespace App\Core\Exceptions;

use App\Core\Response;
use App\Utils\Logger\Logger;
use Throwable;

final class Handler
{
    public function __construct(
        private readonly Logger $logger,
        private readonly bool $debug = false,
    ) {
    }

    /**
     * ثبت استثنا در لاگ — خطاهای 4xx هشدار هستند، 5xx بحرانی.
     */
    public function report(Throwable $e): void
    {
        $context = [
            'exception' => get_class($e),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ];

        if ($e instanceof AppException && $e->statusCode() < 500) {
            $this->logger->warning($e->getMessage(), $context);
            return;
        }

        $this->logger->error($e->getMessage(), $context);
    }

    /**
     * ساخت پاسخ مناسب برای کاربر.
     * API → JSON؛ در حالت debug جزئیات فایل/خط هم اضافه می‌شود.
     */
    public function render(Throwable $e): Response
    {
        $status = $e instanceof AppException ? $e->statusCode() : 500;
        $message = $e->getMessage() !== '' ? $e->getMessage() : 'Internal Server Error';

        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($e instanceof AppException && $e->extra() !== []) {
            $payload['errors'] = $e->extra()['errors'] ?? $e->extra();
        }

        // در حالت debug، برای خطاهای سرور رِدرِیس جزئیات فنی را نشان بده
        if ($this->debug && $status >= 500) {
            $payload['debug'] = [
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => array_slice(explode("\n", $e->getTraceAsString()), 0, 10),
            ];
        }

        return Response::json($payload, $status);
    }

    /** میان‌بر: گزارش + پاسخ، یک‌جا */
    public function handle(Throwable $e): Response
    {
        $this->report($e);
        return $this->render($e);
    }
}
