<?php

declare(strict_types=1);

/**
 * گراف با لیست مجاورت + BFS + DFS + Dijkstra — پیاده‌سازی مستقل و کامل
 *
 * لیست مجاورت: هر رأس، فهرست همسایه‌هایش (با وزن یال) را نگه می‌دارد.
 *
 * جدول پیچیدگی (V رأس، E یال):
 * | عملیات              | پیچیدگی  | توضیح |
 * |---------------------|----------|-------|
 * | addVertex / addEdge | O(1)     | افزودن به فهرست مجاورت |
 * | BFS / DFS           | O(V + E) | هر رأس و یال حداکثر یک‌بار |
 * | Dijkstra (این نسخه) | O(V²)    | انتخاب خطیِ کوچک‌ترین؛ با هیپ O((V+E) log V) |
 */
final class Graph
{
    /** @var array<string, array<string, int>> رأس → [همسایه => وزن یال] */
    private array $adj = [];

    public function addVertex(string $v): void
    {
        $this->adj[$v] ??= [];
    }

    /** افزودن یال (پیش‌فرض دوطرفه) با وزن */
    public function addEdge(string $from, string $to, int $weight = 1, bool $undirected = true): void
    {
        $this->addVertex($from);
        $this->addVertex($to);
        $this->adj[$from][$to] = $weight;
        if ($undirected) {
            $this->adj[$to][$from] = $weight;
        }
    }

    /** @return array<string, int> همسایه‌های یک رأس با وزن */
    public function neighbors(string $v): array
    {
        return $this->adj[$v];
    }

    /** @return array<int, string> */
    public function vertices(): array
    {
        return array_keys($this->adj);
    }

    /**
     * کوتاه‌ترین مسیر از نظرِ تعداد گام (گراف بی‌وزن) با BFS.
     * صف با head-index اجرا شده تا array_shift (که O(n) است) لازم نشود.
     * @return array<int, string> مسیر از from تا to؛ آرایه‌ی خالی یعنی مسیری نیست
     */
    public function shortestPath(string $from, string $to): array
    {
        if ($from === $to) {
            return [$from];
        }
        $queue = [$from];
        $head = 0;
        $parent = [];
        $visited = [$from => true];
        while ($head < count($queue)) {
            $v = $queue[$head++]; // حذف از صف بدون جابه‌جایی
            foreach (array_keys($this->adj[$v]) as $n) {
                if (isset($visited[$n])) {
                    continue;
                }
                $visited[$n] = true;
                $parent[$n] = $v;
                if ($n === $to) {
                    // بازسازی مسیر از مقصد به مبدأ
                    $path = [$to];
                    $c = $to;
                    while ($c !== $from) {
                        $c = $parent[$c];
                        array_unshift($path, $c);
                    }
                    return $path;
                }
                $queue[] = $n;
            }
        }
        return [];
    }

    /**
     * پیمایش عمق‌اول با پشته — ترتیب ملاقات رأس‌ها را برمی‌گرداند.
     * @return array<int, string>
     */
    public function dfs(string $start): array
    {
        $visited = [];
        $stack = [$start];
        while ($stack !== []) {
            $v = array_pop($stack);
            if (isset($visited[$v])) {
                continue;
            }
            $visited[$v] = true;
            // معکوس می‌ریزیم تا همسایه‌های اول، اول ملاقات شوند
            foreach (array_reverse(array_keys($this->adj[$v])) as $n) {
                if (!isset($visited[$n])) {
                    $stack[] = $n;
                }
            }
        }
        return array_keys($visited);
    }

    /**
     * Dijkstra: کوتاه‌ترین مسیر وزن‌دار (وزن‌های نامنفی).
     * نسخه‌ی ساده با انتخاب خطیِ کوچک‌ترین رأس بازدیدنشده — O(V²).
     * @return array{path: array<int, string>, cost: int} cost برابر -1 یعنی مسیری نیست
     */
    public function dijkstra(string $from, string $to): array
    {
        $dist = [$from => 0];
        $parent = [];
        $visited = [];

        while (true) {
            $best = null;
            $bestDist = PHP_INT_MAX;
            foreach (array_keys($this->adj) as $v) { // انتخاب خطی کوچک‌ترین dist بازدیدنشده
                if (!isset($visited[$v]) && isset($dist[$v]) && $dist[$v] < $bestDist) {
                    $best = $v;
                    $bestDist = $dist[$v];
                }
            }
            if ($best === null || $best === $to) {
                break;
            }
            $visited[$best] = true;
            foreach ($this->adj[$best] as $n => $w) {
                $candidate = $dist[$best] + $w;
                if (!isset($dist[$n]) || $candidate < $dist[$n]) {
                    $dist[$n] = $candidate;
                    $parent[$n] = $best;
                }
            }
        }

        if (!isset($dist[$to])) {
            return ['path' => [], 'cost' => -1];
        }
        $path = [$to];
        $c = $to;
        while ($c !== $from) {
            $c = $parent[$c];
            array_unshift($path, $c);
        }
        return ['path' => $path, 'cost' => $dist[$to]];
    }
}
