<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: شبکه‌ی دوستی + نقشه‌ی مترو
 * دوستی: دوستان مشترک + کوتاه‌ترین زنجیره‌ی معرفی (BFS)
 * مترو: کوتاه‌ترین مسیر وزن‌دار با Dijkstra
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/../src/Graph.php';

function check(string $label, mixed $actual, mixed $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(
            "عدم تطابق در «{$label}»: انتظار «" . var_export($expected, true)
            . '» بود، واقعیت «' . var_export($actual, true) . '»'
        );
    }
    echo "  ✔ {$label}" . PHP_EOL;
}

echo str_repeat('=', 62) . PHP_EOL;
echo '  شبکه‌ی دوستی و نقشه‌ی مترو' . PHP_EOL;
echo str_repeat('=', 62) . PHP_EOL . PHP_EOL;

// ================= ۱) شبکه‌ی دوستی =================
echo '۱) شبکه‌ی دوستی:' . PHP_EOL;

$social = new Graph();
$friendships = [
    ['علی', 'سارا'], ['علی', 'رضا'], ['سارا', 'مریم'],
    ['رضا', 'حسین'], ['مریم', 'حسین'], ['مریم', 'نگار'],
    ['حسین', 'بابک'],
];
foreach ($friendships as [$a, $b]) {
    $social->addEdge($a, $b, weight: 1, undirected: true);
}

// دوستان مشترکِ علی و حسین: همسایه‌های مشترک
$aliFriends = array_keys($social->neighbors('علی'));
$hoseinFriends = array_keys($social->neighbors('حسین'));
$mutual = array_values(array_intersect($aliFriends, $hoseinFriends));
echo '   دوستان مشترکِ «علی» و «حسین»: ' . ($mutual === [] ? 'هیچ‌کس' : implode('، ', $mutual)) . PHP_EOL;
check('رضا دوست مشترک است', $mutual, ['رضا']);

// کوتاه‌ترین زنجیره‌ی معرفی از علی به بابک
$chain = $social->shortestPath('علی', 'بابک');
echo '   زنجیره‌ی معرفی علی → بابک: ' . implode(' ⇒ ', $chain) . PHP_EOL;
check('زنجیره‌ی کوتاه ۴ نفره پیدا شد', $chain, ['علی', 'رضا', 'حسین', 'بابک']);

// مسیر غیرواقعی: گرهِ جزیره
$social->addVertex('غریبه');
check('گوشه‌گیر مسیری ندارد', $social->shortestPath('علی', 'غریبه'), []);

// پیمایش DFS از علی: فقط هم‌بندِ علی (غریبه جزیره است و دیده نمی‌شود)
$dfsOrder = $social->dfs('علی');
echo '   DFS از علی: ' . implode(' → ', $dfsOrder) . PHP_EOL;
check('DFS فقط هم‌بندیِ علی را می‌بیند (۷ نفر)', count($dfsOrder), 7);
check('غریبه جزیره است', in_array('غریبه', $dfsOrder, true), false);

// ================= ۲) نقشه‌ی مترو =================
echo PHP_EOL . '۲) نقشه‌ی مترو — کوتاه‌ترین مسیر با Dijkstra (وزن = دقیقه):' . PHP_EOL;

$metro = new Graph();
// خط ۱ (شمال‌جنوب)
$metro->addEdge('تجریش', 'قلهک', 4);
$metro->addEdge('قلهک', 'دکتر شریعتی', 3);
$metro->addEdge('دکتر شریعتی', 'امام خمینی', 5);
// سوار شدن به خط ۴
$metro->addEdge('امام خمینی', 'میدان فردوسی', 3);
$metro->addEdge('میدان فردوسی', 'توپخانه', 2);
$metro->addEdge('توپخانه', 'بازار', 3);
// مسیر جایگزین: خط ۴ از دکتر شریعتی به توپخانه
$metro->addEdge('دکتر شریعتی', 'توپخانه', 9);

$trip = $metro->dijkstra('تجریش', 'بازار');
echo '   مسیر پیشنهادی: ' . implode(' → ', $trip['path']) . PHP_EOL;
echo '   زمان سفر: ' . $trip['cost'] . ' دقیقه' . PHP_EOL;

// مسیرها: (الف) از خط ۴ با تعویض در امام خمینی: 4+3+5+3+2+3 = 20
//          (ب) خط ۴ مستقیم از دکتر شریعتی: 4+3+9+3 = 19  ← برنده!
check('Dijkstra مسیر ۱۹ دقیقه‌ای را برگزید', $trip['cost'], 19);
check(
    'مسیر برنده از توپخانه‌ی مستقیم می‌گذرد',
    $trip['path'],
    ['تجریش', 'قلهک', 'دکتر شریعتی', 'توپخانه', 'بازار'],
);

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo 'نتیجه: BFS هم‌بندی و تعداد گام را حل می‌کند؛ وقتی وزن وارد' . PHP_EOL;
echo 'بازی شود (دقیقه، فاصله، هزینه) نوبت Dijkstra است.' . PHP_EOL;
