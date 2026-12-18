<?php

declare(strict_types=1);

require_once __DIR__ . '/Notifier.php';

/**
 * کانالِ خراب برای «تست دستی»: بدون هیچ زیرساختی، خطای تحویل را قطعی شبیه‌سازی می‌کند.
 * این یعنی تست‌پذیریِ مستقیمِ ثمره‌ی DIP: قطعه‌ها قابل تعویض‌اند.
 */
final class FailingNotifier implements Notifier
{
    public function channelName(): string
    {
        return 'کانال تستیِ خراب';
    }

    public function send(string $recipient, string $message): DeliveryResult
    {
        return new DeliveryResult(
            channel: $this->channelName(),
            status: DeliveryStatus::Failed,
            detail: "شبیه‌سازی خطا برای {$recipient} (بدون تماس با دنیای بیرون)",
        );
    }
}
