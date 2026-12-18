<?php

declare(strict_types=1);

/**
 * گراف و الگوریتم‌های پایه‌ی آن — مستقل و خودکفا
 * نمایش گراف: لیست مجاورت (Adjacency List) — همان چیزی که در دنیای واقعی
 * برای گراف‌های خلوت (Sparse) استفاده می‌شود؛ در PHP یک آرایه‌ی nested کفایت می‌کند.
 */

/**
 * گراف با لیست مجاورت — هر گره فهرست همسایه‌هایش را نگه می‌دارد.
 * جهت‌دار (Directed) یا بدون‌جهت (Undirected) با پرچم سازنده.
 */
final class Graph
{
    /** @var array<string, list<array{to: string, weight: float}>> */
    private array $adjacency = [];

    public function __construct(private readonly bool $directed = true)
    {
    }

    public function isDirected(): bool
    {
        return $this->directed;
    }

    public function addNode(string $id): void
    {
        if (!isset($this->adjacency[$id])) {
            $this->adjacency[$id] = [];
        }
    }

    /** افزودن یال وزن‌دار؛ اگر جهت‌دار نباشد، یالِ معکوس هم اضافه می‌شود */
    public function addEdge(string $from, string $to, float $weight = 1.0): void
    {
        $this->addNode($from);
        $this->addNode($to);
        $this->adjacency[$from][] = ['to' => $to, 'weight' => $weight];
        if (!$this->directed) {
            $this->adjacency[$to][] = ['to' => $from, 'weight' => $weight];
        }
    }

    /** @return list<array{to: string, weight: float}> */
    public function neighbors(string $id): array
    {
        return $this->adjacency[$id] ?? [];
    }

    /** @return list<string> به ترتیب درج */
    public function nodes(): array
    {
        return array_keys($this->adjacency);
    }

    /** @return list<array{from: string, to: string, weight: float}> */
    public function edges(): array
    {
        $out = [];
        foreach ($this->adjacency as $from => $list) {
            foreach ($list as $e) {
                $out[] = ['from' => $from, 'to' => $e['to'], 'weight' => $e['weight']];
            }
        }
        return $out;
    }

    public function edgeWeight(string $from, string $to): ?float
    {
        foreach ($this->adjacency[$from] ?? [] as $e) {
            if ($e['to'] === $to) {
                return $e['weight'];
            }
        }
        return null;
    }

    public function countEdges(): int
    {
        $total = count($this->edges());
        return $this->directed ? $total : intdiv($total, 2);
    }
}

// ───────────────────────── پیمایش BFS و DFS ─────────────────────────

/**
 * پیمایش سطحی (BFS) — O(V + E)؛ ترتیب بازدید بر اساس فاصله (تعداد یال)
 * با صف (FIFO) نزدیک‌ترین گره‌ها اول بازدید می‌شوند.
 */
function bfs_order(Graph $g, string $start): array
{
    $visited = [$start => true];
    $queue = [$start];
    $order = [];
    for ($head = 0; $head < count($queue); $head++) { // صفِ آرایه‌ای بدون array_shift
        $u = $queue[$head];
        $order[] = $u;
        foreach ($g->neighbors($u) as $e) {
            if (!isset($visited[$e['to']])) {
                $visited[$e['to']] = true;
                $queue[] = $e['to'];
            }
        }
    }
    return $order;
}

/**
 * فاصله‌ی (تعداد یال) هر گره از مبدأ با BFS — O(V + E)
 * کوتاه‌ترین مسیرِ «بر حسب تعداد قدم» در گراف بی‌وزن همین است.
 */
function bfs_distances(Graph $g, string $start): array
{
    $dist = [$start => 0];
    $queue = [$start];
    for ($head = 0; $head < count($queue); $head++) {
        $u = $queue[$head];
        foreach ($g->neighbors($u) as $e) {
            if (!isset($dist[$e['to']])) {
                $dist[$e['to']] = $dist[$u] + 1;
                $queue[] = $e['to'];
            }
        }
    }
    return $dist;
}

/**
 * کوتاه‌ترین مسیر بر حسب تعداد یال (BFS) — مسیر به‌صورت فهرست گره‌ها
 */
function bfs_shortest_path(Graph $g, string $start, string $target): ?array
{
    $prev = [$start => null];
    $queue = [$start];
    for ($head = 0; $head < count($queue); $head++) {
        $u = $queue[$head];
        if ($u === $target) {
            $path = [];
            for ($cur = $u; $cur !== null; $cur = $prev[$cur]) {
                $path[] = $cur;
            }
            return array_reverse($path);
        }
        foreach ($g->neighbors($u) as $e) {
            if (!isset($prev[$e['to']])) {
                $prev[$e['to']] = $u;
                $queue[] = $e['to'];
            }
        }
    }
    return null;
}

/**
 * پیمایش عمقی (DFS) به‌صورت تکراری با پشته — O(V + E)
 * همسایه‌ها معکوس روی پشته می‌روند تا اولین همسایه اول پردازش شود.
 */
function dfs_iterative(Graph $g, string $start): array
{
    $visited = [];
    $order = [];
    $stack = [$start];
    while ($stack !== []) {
        $u = array_pop($stack);
        if (isset($visited[$u])) {
            continue;
        }
        $visited[$u] = true;
        $order[] = $u;
        foreach (array_reverse($g->neighbors($u)) as $e) {
            if (!isset($visited[$e['to']])) {
                $stack[] = $e['to'];
            }
        }
    }
    return $order;
}

// ───────────────────────── دور و ترتیب توپولوژیک ─────────────────────────

/**
 * تشخیص دور در گراف جهت‌دار — O(V + E) با رنگ‌آمیزی DFS
 * سفید = دیده‌نشده، خاکستری = در حال پردازش (روی پشته)، سیاه = تمام‌شده.
 * یال به گره‌ی «خاکستری» یعنی دور پیدا شد.
 */
function has_cycle(Graph $g): bool
{
    $color = [];
    foreach ($g->nodes() as $n) {
        $color[$n] = 0;
    }
    $dfs = function (string $u) use (&$dfs, &$color, $g): bool {
        $color[$u] = 1; // خاکستری
        foreach ($g->neighbors($u) as $e) {
            if ($color[$e['to']] === 1) {
                return true; // برگشت به زنجیره‌ی در حال پردازش → دور
            }
            if ($color[$e['to']] === 0 && $dfs($e['to'])) {
                return true;
            }
        }
        $color[$u] = 2; // سیاه
        return false;
    };
    foreach ($g->nodes() as $n) {
        if ($color[$n] === 0 && $dfs($n)) {
            return true;
        }
    }
    return false;
}

/**
 * مرتب‌سازی توپولوژیک با الگوریتم کان (Kahn) — O(V + E)
 * گره‌های بدون پیش‌نیاز (درجه‌ی ورودی صفر) از صف خارج و به ترتیب چیده می‌شوند.
 * اگر تمام گره‌ها چیده نشوند یعنی گراف دور دارد → null.
 */
function topological_sort(Graph $g): ?array
{
    $nodes = $g->nodes();
    $inDegree = array_fill_keys($nodes, 0);
    foreach ($g->edges() as $e) {
        $inDegree[$e['to']]++;
    }
    $queue = [];
    foreach ($nodes as $n) {
        if ($inDegree[$n] === 0) {
            $queue[] = $n;
        }
    }
    $order = [];
    for ($head = 0; $head < count($queue); $head++) {
        $u = $queue[$head];
        $order[] = $u;
        foreach ($g->neighbors($u) as $e) {
            if (--$inDegree[$e['to']] === 0) {
                $queue[] = $e['to'];
            }
        }
    }
    return count($order) === count($nodes) ? $order : null;
}

// ───────────────────────── Dijkstra ─────────────────────────

/**
 * کوتاه‌ترین مسیر وزن‌دار از یک مبدأ (Dijkstra) — O(V²) با این نسخه‌ی ساده
 * (برای گراف‌های بزرگ، صفِ اولویتِ هیپ‌دار آن را O((V+E)·log V) می‌کند).
 * وزن‌ها باید نامنفی باشند. خروجی: فاصله‌ی هر گره + گره‌ی قبلی برای بازسازی مسیر.
 */
function dijkstra(Graph $g, string $source): array
{
    $dist = [];
    $prev = [];
    foreach ($g->nodes() as $n) {
        $dist[$n] = INF;
        $prev[$n] = null;
    }
    $dist[$source] = 0.0;

    // صفِ اولویتِ ساده: هر بار نزدیک‌ترین گره‌ی بازدیدنشده
    $queue = array_fill_keys($g->nodes(), true);
    while ($queue !== []) {
        $u = null;
        $best = INF;
        foreach (array_keys($queue) as $n) {
            if ($dist[$n] < $best) {
                $best = $dist[$n];
                $u = $n;
            }
        }
        if ($u === null) {
            break; // بقیه از مبدأ در دسترس نیستند
        }
        unset($queue[$u]);
        foreach ($g->neighbors($u) as $e) {
            $alt = $dist[$u] + $e['weight'];
            if ($alt < $dist[$e['to']]) {
                $dist[$e['to']] = $alt;
                $prev[$e['to']] = $u; // ریلکس‌کردن یال
            }
        }
    }
    return ['distances' => $dist, 'previous' => $prev];
}

/**
 * کوتاه‌ترین مسیر وزن‌دار بین دو گره — ['path' => فهرست گره‌ها، 'cost' => هزینه]
 * با بازسازی مسیر از مبدأ به مقصد از روی جدول «قبلی‌ها».
 */
function dijkstra_path(Graph $g, string $source, string $target): ?array
{
    $result = dijkstra($g, $source);
    if ($result['distances'][$target] === INF) {
        return null; // مقصد در دسترس نیست
    }
    $path = [];
    for ($cur = $target; $cur !== null; $cur = $result['previous'][$cur]) {
        $path[] = $cur;
    }
    return [
        'path' => array_reverse($path),
        'cost' => $result['distances'][$target],
    ];
}
