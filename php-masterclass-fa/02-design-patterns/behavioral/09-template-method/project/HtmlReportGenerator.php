<?php

declare(strict_types=1);

/** گزارش HTML — همان مراحل + یک hook override شده: جدول بر اساس نام مرتب می‌شود */
final class HtmlReportGenerator extends ReportGenerator
{
    protected function buildHeader(): string
    {
        return '<table border="1">' . PHP_EOL
            . '  <caption>گزارش فروش ماهانه</caption>' . PHP_EOL;
    }

    protected function buildRows(array $rows): string
    {
        $body = '';

        foreach ($rows as $row) {
            $body .= sprintf(
                '  <tr><td>%s</td><td>%d</td><td>%s تومان</td></tr>%s',
                $row->product,
                $row->qty,
                number_format($row->revenue),
                PHP_EOL,
            );
        }

        return $body;
    }

    protected function buildFooter(int $totalRevenue): string
    {
        return sprintf('  <tr><th colspan="2">جمع کل</th><th>%s تومان</th></tr>%s</table>',
            number_format($totalRevenue), PHP_EOL);
    }

    /** hook: در HTML ترتیب نمایشی بر اساس نام محصول، نه درآمد */
    protected function prepareRows(array $rows): array
    {
        usort($rows, static fn (SaleRow $a, SaleRow $b) => $a->product <=> $b->product);

        return $rows;
    }
}
