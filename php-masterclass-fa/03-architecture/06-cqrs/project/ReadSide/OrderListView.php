<?php

declare(strict_types=1);

namespace Cqrs\ReadSide;

use Cqrs\Domain\OrderCancelled;
use Cqrs\Domain\OrderPlaced;

/**
 * پروجکشن «تابلو سفارش‌ها» — سمت خواندن.
 * از رویدادها بازسازی می‌شود؛ یک آرایه‌ی مسطح است که کوئری رویش
 * یک loop ساده است — نه join، نه aggregate، نه رفت‌وبرگشت به دیتابیس.
 */
final class OrderListView
{
    /** @var array<string, OrderRow> */
    private array $rows = [];

    public function applyOrderPlaced(OrderPlaced $event): void
    {
        $this->rows[$event->orderId] = new OrderRow(
            $event->orderId,
            $event->customer,
            $event->lines,
            $event->total,
        );
    }

    public function applyOrderCancelled(OrderCancelled $event): void
    {
        $this->rows[$event->orderId]?->cancel($event->reason);
    }

    /** رندر تابلو — خروجی آماده‌ی UI پنل ادمین
     *  ستون‌ها با « | » جدا می‌شوند؛ str_pad با متن فارسی (چندبایتی و RTL)
     *  عرض را برحسب بایت می‌شمارد و چیدمان را خراب می‌کند. */
    public function render(): string
    {
        $out = implode(' | ', ['شناسه سفارش', 'مشتری', 'کتاب‌ها', 'مبلغ', 'وضعیت']) . PHP_EOL
            . str_repeat('─', 86) . PHP_EOL;
        foreach ($this->rows as $row) {
            $status = $row->status
                . ($row->cancelledReason !== '' ? " ({$row->cancelledReason})" : '');
            $out .= implode(' | ', [
                $row->orderId,
                $row->customer,
                $row->itemsSummary(),
                $row->formattedTotal(),
                $status,
            ]) . PHP_EOL;
        }

        return $out;
    }

    /** کوئری: کل مبلغ سفارش‌های فعال — یک loop روی آرایه‌ی آماده */
    public function activeRevenue(): int
    {
        $sum = 0;
        foreach ($this->rows as $row) {
            if ($row->status === 'فعال') {
                $sum += $row->total;
            }
        }

        return $sum;
    }

    public function rowCount(): int
    {
        return count($this->rows);
    }
}
