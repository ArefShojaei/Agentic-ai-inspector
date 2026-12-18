<?php

declare(strict_types=1);

/**
 * سازنده‌ی گزارش (متد الگو).
 * متد generate() اسکلتِ ثابتِ الگوریتم است و final شده:
 *     آماده‌سازی داده ← ساخت سربرگ ← ساخت ردیف‌ها ← ساخت پانوشت
 * فرزندان فقط «جزئیات» هر مرحله را پیاده می‌کنند.
 */
abstract class ReportGenerator
{
    /** @var SaleRow[] */
    private array $rows = [];

    final public function addRow(SaleRow $row): void
    {
        $this->rows[] = $row;
    }

    /** متد الگو: مراحل یکسان برای هر فرمت — این ترتیب هرگز عوض نمی‌شود */
    final public function generate(): string
    {
        $rows = $this->prepareRows($this->rows);

        return implode('', [
            $this->buildHeader(),
            $this->buildRows($rows),
            $this->buildFooter($this->totalRevenue($rows)),
        ]);
    }

    // ---- مراحل ثابت (مشترک) ----

    /** @param SaleRow[] $rows */
    private function totalRevenue(array $rows): int
    {
        return array_sum(array_map(static fn (SaleRow $r) => $r->revenue, $rows));
    }

    /** مرتب‌سازی پیش‌فرض بر اساس درآمد — فرزند می‌تواند override کند (hook) */
    protected function prepareRows(array $rows): array
    {
        usort($rows, static fn (SaleRow $a, SaleRow $b) => $b->revenue <=> $a->revenue);

        return $rows;
    }

    // ---- مراحل متغیر: هر فرمت، پیاده‌سازی خودش ----

    abstract protected function buildHeader(): string;

    /** @param SaleRow[] $rows */
    abstract protected function buildRows(array $rows): string;

    abstract protected function buildFooter(int $totalRevenue): string;
}
