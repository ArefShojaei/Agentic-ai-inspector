<?php

declare(strict_types=1);

/**
 * پروژه‌ی مبحث گراف: سه سناریوی واقعی
 * ۱) مسیریابی ارسال بسته بین شهرها با Dijkstra روی گراف وزنیِ جهت‌دار
 * ۲) ترتیب مراحل ساخت نرم‌افزار (CI/CD) با مرتب‌سازی توپولوژیک
 * ۳) تشخیص دور در وابستگی‌های ماژول‌ها (وابستگی حلقوی = کابوس کامپوزر)
 */

require_once __DIR__ . '/../src/graph.php';

function bench_ms(callable $fn): float
{
    $start = hrtime(true);
    $fn();
    return (hrtime(true) - $start) / 1e6;
}

function check(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "خطای راستی‌آزمایی: {$label}" . PHP_EOL);
        exit(1);
    }
    echo "  ✓ {$label}" . PHP_EOL;
}

echo "╔══════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║   مبحث ۰۹ — گراف: مسیریابی بسته، ترتیب ساخت، تشخیص دور   ║" . PHP_EOL;
echo "╚══════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۱】 راستی‌آزمایی درستی الگوریتم‌ها (گراف‌های کوچکِ شناخته‌شده)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;

// گراف لوزی: a→b→d و a→c→d
$diamond = new Graph(true);
$diamond->addEdge('a', 'b');
$diamond->addEdge('a', 'c');
$diamond->addEdge('b', 'd');
$diamond->addEdge('c', 'd');
check(dfs_iterative($diamond, 'a') === ['a', 'b', 'd', 'c'], 'DFS تکراری روی گراف لوزی = a,b,d,c');
check(bfs_order($diamond, 'a') === ['a', 'b', 'c', 'd'], 'BFS روی گراف لوزی = a,b,c,d (سطح به سطح)');
check(bfs_distances($diamond, 'a') === ['a' => 0, 'b' => 1, 'c' => 1, 'd' => 2], 'فاصله‌ی BFS: d دو قدم از a');
check(bfs_shortest_path($diamond, 'a', 'd') === ['a', 'b', 'd'], 'مسیر BFS از a تا d = a→b→d');
check(has_cycle($diamond) === false, 'گراف لوزی دور ندارد');

// گراف خطی برای Dijkstra: مسیر ارزان‌تر از مسیر مستقیم
$mini = new Graph(true);
$mini->addEdge('a', 'b', 1.0);
$mini->addEdge('a', 'c', 4.0);
$mini->addEdge('b', 'c', 2.0);
$mini->addEdge('b', 'd', 6.0);
$mini->addEdge('c', 'd', 3.0);
$d = dijkstra($mini, 'a');
check($d['distances'] === ['a' => 0.0, 'b' => 1.0, 'c' => 3.0, 'd' => 6.0], 'Dijkstra: مسیر غیرمستقیم a→b→c از مستقیم a→c ارزان‌تر است');
$p = dijkstra_path($mini, 'a', 'd');
check($p === ['path' => ['a', 'b', 'c', 'd'], 'cost' => 6.0], 'بازسازی مسیر Dijkstra: a→b→c→d با هزینه ۶');

// گراف بدون‌جهت: یال دوسویه
$undirected = new Graph(false);
$undirected->addEdge('a', 'b');
$undirected->addEdge('b', 'c');
check($undirected->countEdges() === 2, 'گراف بدون‌جهت: دو یال (هر یال دوسویه ذخیره شد)');
check($undirected->edgeWeight('b', 'a') === 1.0 && $undirected->edgeWeight('a', 'b') === 1.0, 'دسترسی از هر دو جهت برابر است');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۲】 مسیریابی بسته: شبکه‌ی ارسال بین ۸ شهر (Dijkstra وزن‌دار)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$routes = new Graph(true); // جهت‌دار: هزینه‌ی ارسال در هر مسیر جداگانه (هزار تومان)
$routes->addEdge('تهران', 'قزوین', 5);
$routes->addEdge('تهران', 'اصفهان', 30); // مسیر مستقیمِ گران
$routes->addEdge('تهران', 'مشهد', 90);
$routes->addEdge('قزوین', 'همدان', 8);
$routes->addEdge('همدان', 'اصفهان', 10);
$routes->addEdge('اصفهان', 'شیراز', 12);
$routes->addEdge('اصفهان', 'یزد', 9);
$routes->addEdge('شیراز', 'کرمان', 15);
$routes->addEdge('یزد', 'کرمان', 10);

echo "  یال‌های شبکه (مبدأ → مقصد : هزینه):" . PHP_EOL;
foreach ($routes->edges() as $e) {
    echo sprintf("    %-8s → %-8s : %2.0f", $e['from'], $e['to'], $e['weight']) . PHP_EOL;
}
echo PHP_EOL;

echo "  فاصله‌ی هر شهر از انبار تهران (تعداد قدم — BFS):" . PHP_EOL;
foreach (bfs_distances($routes, 'تهران') as $city => $hops) {
    echo sprintf("    %-8s : %d قدم", $city, $hops) . PHP_EOL;
}
check(bfs_distances($routes, 'تهران') === [
    'تهران' => 0, 'قزوین' => 1, 'اصفهان' => 1, 'مشهد' => 1,
    'همدان' => 2, 'شیراز' => 2, 'یزد' => 2, 'کرمان' => 3,
], 'فاصله‌های BFS دقیقاً مطابق انتظار');

echo PHP_EOL;
echo "  ترتیب بازدید BFS از تهران: " . implode(' → ', bfs_order($routes, 'تهران')) . PHP_EOL;
echo "  ترتیب بازدید DFS از تهران: " . implode(' → ', dfs_iterative($routes, 'تهران')) . PHP_EOL;
$dfsOrder = dfs_iterative($routes, 'تهران');
check(count($dfsOrder) === 8 && $dfsOrder[0] === 'تهران', 'DFS هر ۸ شهر را دقیقاً یک بار بازدید می‌کند');
check($routes->neighbors('مشهد') === [], 'مشهد بن‌بست است: هیچ یال خروجی ندارد (مقصد نهایی)');

// مقایسه‌ی مسیر «کم‌قدم‌ترین» (BFS) با «ارزان‌ترین» (Dijkstra) به کرمان
$bfsPath = bfs_shortest_path($routes, 'تهران', 'کرمان');
echo PHP_EOL . "  بسته به مقصد «کرمان»:" . PHP_EOL;
echo '    کم‌قدم‌ترین مسیر (BFS):    ' . implode(' → ', $bfsPath) . sprintf(' (%d قدم)', count($bfsPath) - 1) . PHP_EOL;
$tDij = bench_ms(fn () => dijkstra_path($routes, 'تهران', 'کرمان'));
$cheap = dijkstra_path($routes, 'تهران', 'کرمان');
echo '    ارزان‌ترین مسیر (Dijkstra): ' . implode(' → ', $cheap['path']) . sprintf(' (هزینه %.0f)', $cheap['cost']) . PHP_EOL;
check($bfsPath === ['تهران', 'اصفهان', 'شیراز', 'کرمان'], 'BFS مسیر سه‌قدمیِ شیراز را انتخاب می‌کند');
check($cheap['path'] === ['تهران', 'قزوین', 'همدان', 'اصفهان', 'یزد', 'کرمان'], 'Dijkstra مسیر پنج‌قدمیِ ارزان‌تر را انتخاب می‌کند');
check((int) $cheap['cost'] === 42, 'هزینه‌ی مسیر ارزان = ۵+۸+۱۰+۹+۱۰ = ۴۲');

$toShiraz = dijkstra_path($routes, 'تهران', 'شیراز');
echo PHP_EOL . '  مقصد «شیراز»:' . PHP_EOL;
echo '    مسیر مستقیمِ ظاهری: تهران → اصفهان → شیراز = ۳۰ + ۱۲ = ۴۲' . PHP_EOL;
echo '    مسیر بهینه:        ' . implode(' → ', $toShiraz['path']) . sprintf(' = هزینه %.0f', $toShiraz['cost']) . PHP_EOL;
check($toShiraz['path'] === ['تهران', 'قزوین', 'همدان', 'اصفهان', 'شیراز'], 'Dijkstra مسیر غیرمستقیم را ترجیح می‌دهد');
check((int) $toShiraz['cost'] === 35, 'هزینه‌ی مسیر بهینه شیراز = ۳۵ (۷ واحد کمتر از مسیر مستقیم)');
check(dijkstra_path($routes, 'کرمان', 'تهران') === null, 'گراف جهت‌دار است: مسیر برگشتی وجود ندارد → null');
echo sprintf("  زمان Dijkstra روی این گراف: %.3f میلی‌ثانیه", $tDij) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۳】 ترتیب ساخت نرم‌افزار: مراحل CI/CD با مرتب‌سازی توپولوژیک" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$build = new Graph(true);
$build->addNode('نصب وابستگی‌ها');
$build->addNode('بازبینی کد');
$build->addNode('تست‌های واحد');
$build->addNode('مهاجرت دیتابیس');
$build->addNode('داده‌ی اولیه');
$build->addNode('تست‌های یکپارچه');
$build->addNode('ساخت دارایی‌ها');
$build->addNode('انتشار');
$build->addEdge('نصب وابستگی‌ها', 'بازبینی کد');
$build->addEdge('نصب وابستگی‌ها', 'تست‌های واحد');
$build->addEdge('نصب وابستگی‌ها', 'مهاجرت دیتابیس');
$build->addEdge('نصب وابستگی‌ها', 'ساخت دارایی‌ها');
$build->addEdge('مهاجرت دیتابیس', 'داده‌ی اولیه');
$build->addEdge('بازبینی کد', 'تست‌های یکپارچه');
$build->addEdge('تست‌های واحد', 'تست‌های یکپارچه');
$build->addEdge('داده‌ی اولیه', 'تست‌های یکپارچه');
$build->addEdge('تست‌های یکپارچه', 'انتشار');
$build->addEdge('ساخت دارایی‌ها', 'انتشار');

$order = topological_sort($build);
check($order !== null, 'گراف CI/CD دور ندارد → ترتیب معتبر وجود دارد');
check(count($order) === 8, 'هر ۸ مرحله در ترتیب آمده‌اند');
check($order[0] === 'نصب وابستگی‌ها', 'اولین مرحله = نصب وابستگی‌ها (هیچ پیش‌نیازی ندارد)');
check($order[7] === 'انتشار', 'آخرین مرحله = انتشار (به همه وابسته است)');

// راستی‌آزمایی مستقل: هر یال باید از مرحله‌ای زودتر به مرحله‌ای دیرتر برود
$position = array_flip($order);
$valid = true;
foreach ($build->edges() as $e) {
    if ($position[$e['from']] >= $position[$e['to']]) {
        $valid = false;
    }
}
check($valid, 'همه‌ی ۱۰ وابستگی در ترتیب رعایت شده‌اند (هر پیش‌نیاز قبل از وابسته)');

echo "  ترتیب پیشنهادی خط لوله (Kahn):" . PHP_EOL;
foreach ($order as $i => $task) {
    echo sprintf("    گام %d: %s", $i + 1, $task) . PHP_EOL;
}
$tTopo = bench_ms(fn () => topological_sort($build));
echo sprintf("  زمان مرتب‌سازی توپولوژیک: %.3f میلی‌ثانیه", $tTopo) . PHP_EOL;
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۴】 تشخیص دور: وابستگی حلقوی بین ماژول‌ها" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$modules = new Graph(true);
$modules->addEdge('ماژول پرداخت', 'ماژول فاکتور');
$modules->addEdge('ماژول فاکتور', 'ماژول اعلان');
$modules->addEdge('ماژول اعلان', 'ماژول پرداخت'); // دورِ کامل!
check(has_cycle($modules) === true, 'دورِ پرداخت ← فاکتور ← اعلان ← پرداخت شناسایی شد');
check(topological_sort($modules) === null, 'با دور، ترتیب توپولوژیک ممکن نیست → null');

$healthy = new Graph(true);
$healthy->addEdge('ماژول کاربر', 'ماژول سفارش');
$healthy->addEdge('ماژول کاربر', 'ماژول اعلان');
$healthy->addEdge('ماژول سفارش', 'ماژول فاکتور');
check(has_cycle($healthy) === false, 'گراف سلسله‌مراتبی سالم، دور ندارد');
check(topological_sort($healthy) !== null, 'گراف سالم ترتیب ساخت دارد');
echo PHP_EOL;
echo "نتیجه: هر گره و رابطه‌ای که «به هم وابسته‌اند» یک گراف‌اند — شهرها و جاده‌ها،" . PHP_EOL;
echo "ماژول‌ها و useها، مراحل CI و پیش‌نیازها؛ با همان چند الگوریتم پایه همه‌شان حل می‌شوند." . PHP_EOL;
