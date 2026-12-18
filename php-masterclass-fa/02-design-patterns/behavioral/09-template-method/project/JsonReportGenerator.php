<?php

declare(strict_types=1);

/** گزارش JSON — همان مراحل، خروجی JSON */
final class JsonReportGenerator extends ReportGenerator
{
    protected function buildHeader(): string
    {
        return '{"report": "فروش ماهانه", "rows": [';
    }

    protected function buildRows(array $rows): string
    {
        $items = array_map(
            static fn (SaleRow $r) => sprintf(
                '{"product": "%s", "qty": %d, "revenue": %d}',
                $r->product,
                $r->qty,
                $r->revenue,
            ),
            $rows,
        );

        return implode(', ', $items);
    }

    protected function buildFooter(int $totalRevenue): string
    {
        return sprintf('], "total": %d}', $totalRevenue);
    }
}
