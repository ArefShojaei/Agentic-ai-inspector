<?php

declare(strict_types=1);

/** گزارش CSV — همان مراحل، خروجی CSV */
final class CsvReportGenerator extends ReportGenerator
{
    protected function buildHeader(): string
    {
        return 'محصول,تعداد,درآمد' . PHP_EOL; // نکته: سربرگ به‌عنوان ردیف اول CSV
    }

    protected function buildRows(array $rows): string
    {
        return implode('', array_map(
            static fn (SaleRow $r) => sprintf("%s,%d,%d%s", $r->product, $r->qty, $r->revenue, PHP_EOL),
            $rows,
        ));
    }

    protected function buildFooter(int $totalRevenue): string
    {
        return 'جمع,,' . $totalRevenue . PHP_EOL;
    }
}
