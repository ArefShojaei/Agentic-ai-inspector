<?php

declare(strict_types=1);

namespace EventDriven\Subscribers;

use EventDriven\Domain\OrderPlaced;

/**
 * مشترک جستجو — سند سفارش را در ایندکس جستجو (مثل Elasticsearch) می‌نویسد.
 */
final class SearchIndexerSubscriber
{
    /** @var list<string> */
    private array $indexedDocuments = [];

    public function onOrderPlaced(OrderPlaced $event): void
    {
        $keywords = implode('، ', array_map(
            static fn (array $line): string => $line['title'],
            $event->lines,
        ));
        $this->indexedDocuments[] = "doc:{$event->orderId}";
        echo "🔍 [جستجو] سند {$event->orderId} ایندکس شد (کلیدواژه‌ها: {$keywords})" . PHP_EOL;
    }

    /** @return list<string> */
    public function indexedDocuments(): array
    {
        return $this->indexedDocuments;
    }
}
