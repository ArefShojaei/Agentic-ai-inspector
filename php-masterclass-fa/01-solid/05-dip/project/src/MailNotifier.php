<?php

declare(strict_types=1);

require_once __DIR__ . '/Notifier.php';
require_once __DIR__ . '/DeliveryResult.php';
require_once __DIR__ . '/SmtpTransport.php';

/** کانال ایمیل: به انتزاعِ SmtpTransport تکیه دارد (نه به داخلِ SMTP) */
final class MailNotifier implements Notifier
{
    public function __construct(
        private readonly SmtpTransport $transport,
        private readonly string $from = 'no-reply@shop.ir',
    ) {
    }

    public function channelName(): string
    {
        return 'ایمیل';
    }

    public function send(string $recipient, string $message): DeliveryResult
    {
        $ok = $this->transport->deliver($recipient, "از: {$this->from}\n{$message}");

        return new DeliveryResult(
            channel: $this->channelName(),
            status: $ok ? DeliveryStatus::Delivered : DeliveryStatus::Failed,
            detail: $ok ? "ایمیل به {$recipient} ارسال شد" : "آدرس {$recipient} معتبر نیست",
        );
    }
}
