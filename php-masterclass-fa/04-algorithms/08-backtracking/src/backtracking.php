<?php

declare(strict_types=1);

/**
 * الگوریتم‌های بازگشت به عقب (Backtracking)
 * ایده‌ی مشترک: یک انتخاب می‌کنیم، جلو می‌رویم؛ اگر به بن‌بست رسیدیم
 * انتخاب را پس می‌گیریم و سراغ گزینه‌ی بعدی می‌رویم (جستجوی عمقی + هرس).
 */

// ───────────────────────── N-وزیر ─────────────────────────

/**
 * همه‌ی چیدمان‌های ممکنِ n وزیر روی صفحه‌ی n×n — O(n!) با هرس
 * هر راه‌حل: آرایه‌ای به طول n که اندیسش سطر و مقدارش ستونِ وزیرِ آن سطر است.
 * حمله‌ی قطری با دو مجموعه (row−col و row+col) در O(1) چک می‌شود.
 */
function n_queens_solutions(int $n): array
{
    $solutions = [];
    $cols = [];      // cols[row] = ستون وزیر سطر row
    $usedCols = [];  // ستون‌های اشغال‌شده
    $usedD1 = [];    // قطرِ «row − col»
    $usedD2 = [];    // قطرِ «row + col»

    $place = function (int $row) use (&$place, &$solutions, &$cols, &$usedCols, &$usedD1, &$usedD2, $n): void {
        if ($row === $n) {
            $solutions[] = $cols; // یک چیدمانِ کامل و بدون حمله
            return;
        }
        for ($col = 0; $col < $n; $col++) {
            // هرس: هر ستون یا قطرِ تهدیدشده فوراً حذف می‌شود
            if (isset($usedCols[$col]) || isset($usedD1[$row - $col]) || isset($usedD2[$row + $col])) {
                continue;
            }
            // انتخاب: وزیر را در (row, col) بگذار
            $cols[$row] = $col;
            $usedCols[$col] = true;
            $usedD1[$row - $col] = true;
            $usedD2[$row + $col] = true;
            // جلو برو
            $place($row + 1);
            // پس گرفتن انتخاب (backtrack)
            unset($usedCols[$col], $usedD1[$row - $col], $usedD2[$row + $col]);
        }
    };
    $place(0);
    return $solutions;
}

// ───────────────────────── جایگشت و ترکیب ─────────────────────────

/**
 * همه‌ی جایگشت‌های (Permutation) یک مجموعه — O(n × n!)
 * با آرایه‌ی $used از انتخابِ تکراری جلوگیری می‌کنیم؛ ترتیبِ خروجی لکسیکوگرافیکِ ورودی است.
 */
function permutations(array $items): array
{
    $out = [];
    $current = [];
    $used = array_fill(0, count($items), false);

    $backtrack = function (int $depth) use (&$backtrack, &$out, &$current, &$used, $items): void {
        if ($depth === count($items)) {
            $out[] = $current; // یک جایگشت کامل
            return;
        }
        foreach ($items as $i => $item) {
            if ($used[$i]) {
                continue; // این عنصر قبلاً در این شاخه برداشته شده
            }
            $used[$i] = true;
            $current[] = $item;
            $backtrack($depth + 1);
            array_pop($current); // پس گرفتن
            $used[$i] = false;
        }
    };
    $backtrack(0);
    return $out;
}

/**
 * همه‌ی ترکیب‌های k عنصری (ترتیب مهم نیست) — O(C(n, k) × k)
 * با «شاخصِ شروع» تضمین می‌کنیم هر ترکیب فقط یک بار (به ترتیب صعودی) تولید شود.
 */
function combinations(array $items, int $k): array
{
    $out = [];
    $current = [];
    $n = count($items);

    $backtrack = function (int $start, int $depth) use (&$backtrack, &$out, &$current, $items, $n, $k): void {
        if ($depth === $k) {
            $out[] = $current;
            return;
        }
        for ($i = $start; $i < $n; $i++) {
            $current[] = $items[$i];
            $backtrack($i + 1, $depth + 1); // فقط عناصرِ بعد از i
            array_pop($current);
        }
    };
    $backtrack(0, 0);
    return $out;
}

// ───────────────────────── سودوکو ─────────────────────────

/**
 * آیا می‌توان v در خانه‌ی (row, col) گذاشت؟ — سطر، ستون و مربع ۳×۳ چک می‌شود
 */
function sudoku_can_place(array $board, int $row, int $col, int $v): bool
{
    for ($i = 0; $i < 9; $i++) {
        if ($board[$row][$i] === $v || $board[$i][$col] === $v) {
            return false;
        }
    }
    $boxRow = 3 * intdiv($row, 3);
    $boxCol = 3 * intdiv($col, 3);
    for ($r = $boxRow; $r < $boxRow + 3; $r++) {
        for ($c = $boxCol; $c < $boxCol + 3; $c++) {
            if ($board[$r][$c] === $v) {
                return false;
            }
        }
    }
    return true;
}

/**
 * حل سودوکو با بازگشت به عقب — بدترین حالت O(9^خالی‌ها)، عملاً با هرس بسیار سریع
 * ورودی: صفحه‌ی ۹×۹ که 0 یعنی خالی. خروجی: صفحه‌ی حل‌شده یا null اگر بی‌جواب باشد.
 * $onStep: اگر داده شود، بعد از هر قرارگیری صدا زده می‌شود:
 *   fn(array $board, int $step, int $backtracks): void
 *   $step = شماره‌ی قرارگیری، $backtracks = چند بار تا اینجا عقب‌نشینی شده
 */
function solve_sudoku(array $board, ?callable $onStep = null): ?array
{
    $backtracks = 0;

    $solve = function (int $cell) use (&$solve, &$board, $onStep, &$backtracks): bool {
        if ($cell === 81) {
            return true; // همه‌ی خانه‌ها پر شد
        }
        $row = intdiv($cell, 9);
        $col = $cell % 9;
        if ($board[$row][$col] !== 0) {
            return $solve($cell + 1); // سرنخِ از پیش موجود
        }
        for ($v = 1; $v <= 9; $v++) {
            if (sudoku_can_place($board, $row, $col, $v)) {
                $board[$row][$col] = $v; // انتخاب
                if ($onStep !== null) {
                    $onStep($board, $cell + 1, $backtracks);
                }
                if ($solve($cell + 1)) {
                    return true;
                }
                $board[$row][$col] = 0; // بن‌بست؛ پس گرفتن انتخاب
                $backtracks++;
            }
        }
        return false; // هیچ رقمی جواب نداد
    };

    return $solve(0) ? $board : null;
}

/**
 * اعتبارسنجی صفحه‌ی کامل سودوکو — هر سطر/ستون/مربع باید دقیقاً ۱ تا ۹ باشد
 */
function sudoku_is_valid(array $board): bool
{
    $full = fn (array $cells): bool => count(array_unique($cells)) === 9 && array_sum($cells) === 45;
    for ($i = 0; $i < 9; $i++) {
        $col = array_map(fn (int $r): int => $board[$r][$i], range(0, 8));
        if (!$full($board[$i]) || !$full($col)) {
            return false;
        }
    }
    for ($br = 0; $br < 9; $br += 3) {
        for ($bc = 0; $bc < 9; $bc += 3) {
            $box = [];
            for ($r = $br; $r < $br + 3; $r++) {
                for ($c = $bc; $c < $bc + 3; $c++) {
                    $box[] = $board[$r][$c];
                }
            }
            if (!$full($box)) {
                return false;
            }
        }
    }
    return true;
}
