<?php

declare(strict_types=1);

namespace Cqrs\WriteSide;

/**
 * فرمان نوشتن: «سفارش را لغو کن».
 */
final class CancelOrderCommand
{
    public function __construct(
        public readonly string $orderId,
        public readonly string $reason,
    ) {
    }
}
