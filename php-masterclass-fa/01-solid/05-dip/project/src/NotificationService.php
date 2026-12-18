<?php

declare(strict_types=1);

require_once __DIR__ . '/Notifier.php';
require_once __DIR__ . '/Logger.php';
require_once __DIR__ . '/DeliveryResult.php';

/**
 * سرویس نوتیفیکیشن — سطحِ بالا.
 * فقط به قراردادِ Notifier تکیه می‌کند؛ کانالِ فعال از کانتینر به آن تزریق می‌شود.
 */
final class NotificationService
{
    public function __construct(
        private readonly Notifier $notifier,
        private readonly Logger $logger,
    ) {
    }

    public function notify(string $recipient, string $message): DeliveryResult
    {
        $result = $this->notifier->send($recipient, $message);

        match ($result->status) {
            DeliveryStatus::Delivered => $this->logger->info("پیام از طریق «{$result->channel}» تحویل شد: {$result->detail}"),
            DeliveryStatus::Failed => $this->logger->error("تحویل از طریق «{$result->channel}» شکست خورد: {$result->detail}"),
        };

        return $result;
    }
}
