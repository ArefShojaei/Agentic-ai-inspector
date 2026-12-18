<?php

declare(strict_types=1);

require_once __DIR__ . '/Notifier.php';
require_once __DIR__ . '/DeliveryResult.php';
require_once __DIR__ . '/SlackClient.php';

/** کانال Slack: برای تیم فنی، با کلاینتِ وب‌هوکِ تزریق‌شده */
final class SlackNotifier implements Notifier
{
    public function __construct(
        private readonly SlackClient $client,
        private readonly string $defaultChannel = '#ops',
    ) {
    }

    public function channelName(): string
    {
        return 'Slack';
    }

    public function send(string $recipient, string $message): DeliveryResult
    {
        $ok = $this->client->post($recipient, $message);

        return new DeliveryResult(
            channel: $this->channelName(),
            status: $ok ? DeliveryStatus::Delivered : DeliveryStatus::Failed,
            detail: $ok ? "پیام در کانال {$recipient} پست شد" : "کانال {$recipient} معتبر نیست",
        );
    }
}
