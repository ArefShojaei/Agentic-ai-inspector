<?php

declare(strict_types=1);

require_once __DIR__ . '/Notifier.php';
require_once __DIR__ . '/DeliveryResult.php';
require_once __DIR__ . '/SmsGateway.php';

/** کانال پیامک: به درگاه پیامکی تزریق‌شده تکیه دارد */
final class SmsNotifier implements Notifier
{
    public function __construct(private readonly SmsGateway $gateway)
    {
    }

    public function channelName(): string
    {
        return 'پیامک';
    }

    public function send(string $recipient, string $message): DeliveryResult
    {
        $ok = $this->gateway->push($recipient, $message);

        return new DeliveryResult(
            channel: $this->channelName(),
            status: $ok ? DeliveryStatus::Delivered : DeliveryStatus::Failed,
            detail: $ok ? "پیامک به {$recipient} ارسال شد" : "شماره {$recipient} معتبر نیست",
        );
    }
}
