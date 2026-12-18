<?php

declare(strict_types=1);

/** وضعیت تحویل پیام */
enum DeliveryStatus: string
{
    case Delivered = 'delivered';
    case Failed = 'failed';
}

/** شیء ارزشِ نتیجه‌ی ارسال */
final class DeliveryResult
{
    public function __construct(
        public readonly string $channel,
        public readonly DeliveryStatus $status,
        public readonly string $detail,
    ) {
    }

    public function line(): string
    {
        $icon = match ($this->status) {
            DeliveryStatus::Delivered => '✔',
            DeliveryStatus::Failed => '✘',
        };

        return "{$icon} [{$this->channel}] {$this->detail}";
    }
}
