<?php

declare(strict_types=1);

require_once __DIR__ . '/NotificationChannel.php';

/**
 * انتزاع (Abstraction) — محورِ «نوع پیام»
 * پیام‌ها متنِ هدفمند می‌سازند و تحویل را به کانالِ درون‌شان واگذار می‌کنند.
 */
abstract class Notification
{
    public function __construct(protected readonly NotificationChannel $channel)
    {
    }

    abstract public function notify(string $recipient, array $data): string;

    /** برش متن به حداکثر توان کانال — منطق مشترک روی «پل» */
    protected function fitToChannel(string $body): string
    {
        $max = $this->channel->maxBodyLength();

        if (mb_strlen($body) <= $max) {
            return $body;
        }

        return mb_substr($body, 0, $max - 1) . '…';
    }
}

/** هشدار امنیتی: فوری و با پیش‌شماره */
final class SecurityAlert extends Notification
{
    public function notify(string $recipient, array $data): string
    {
        $body = sprintf(
            'ورود جدید به حساب شما از IP %s در ساعت %s. اگر شما نبودید فوراً رمز را تغییر دهید.',
            $data['ip'],
            $data['time'],
        );

        return $this->channel->deliver($recipient, '🔐 ' . $this->fitToChannel($body));
    }
}

/** یادآور پرداخت: مهلت‌دار و محترمانه */
final class PaymentReminder extends Notification
{
    public function notify(string $recipient, array $data): string
    {
        $body = sprintf(
            'قسط %s ریالی شما تا %s مهلت دارد. با تشکر از همراهی شما.',
            number_format($data['amount']),
            $data['dueDate'],
        );

        return $this->channel->deliver($recipient, '⏰ ' . $this->fitToChannel($body));
    }
}
