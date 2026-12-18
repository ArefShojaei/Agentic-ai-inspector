<?php

declare(strict_types=1);

namespace BookWarehouse\Console;

use BookWarehouse\Domain\WarehouseException;
use BookWarehouse\Service\InventoryService;

/** لایه‌ی کنسول: مسیریابی دستورها و ترجمه‌ی استثناها به پیام — بدون هیچ منطق دامنه‌ای */
final class ConsoleApp
{
    public function __construct(
        private readonly InventoryService $service,
        private readonly ConsoleWriter $writer,
    ) {
    }

    public function run(string $command, array $args = []): string
    {
        try {
            return match ($command) {
                'add' => $this->writer->bookAdded($this->service->addBook(
                    (string) ($args['title'] ?? ''),
                    (string) ($args['isbn'] ?? ''),
                    (int) ($args['price'] ?? 0),
                    (int) ($args['qty'] ?? 0),
                    (string) ($args['category'] ?? 'عمومی'),
                )),
                'sell' => $this->writer->bookSold(
                    $this->service->sellBook((string) ($args['isbn'] ?? ''), (int) ($args['qty'] ?? 0)),
                    (int) ($args['qty'] ?? 0)
                ),
                'search' => $this->writer->searchResults(
                    trim((string) ($args['term'] ?? '')),
                    $this->service->searchByTitle((string) ($args['term'] ?? ''))
                ),
                'low-stock' => $this->writer->lowStockReport($this->service->lowStockBooks()),
                'stats' => $this->writer->statsReport($this->service->stats()),
                default => "دستور ناشناخته: {$command}",
            };
        } catch (WarehouseException $e) {
            // تمام خطاهای دامنه، اینجا به پیام کنسول ترجمه می‌شوند
            return 'خطا: ' . $e->getMessage();
        }
    }
}
