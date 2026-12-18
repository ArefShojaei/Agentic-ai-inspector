<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: سه کاربرد واقعی پشته
 * ۱) ویرایشگر متن با Undo (پشته‌ی عملیات)
 * ۲) بررسی توازن براکت کد PHP (پارسر کوچک رشته/کامنت)
 * ۳) تبدیل infix به postfix + ارزیابی
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/../src/Stack.php';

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
echo '  سه کاربرد پشته: Undo، توازن براکت، عبارت‌نگاری' . PHP_EOL;
echo str_repeat('=', 62) . PHP_EOL . PHP_EOL;

// ================= ۱) ویرایشگر متن با Undo =================
echo '۱) ویرایشگر متن با Undo:' . PHP_EOL;

final class TextEditor
{
    private string $text = '';
    private Stack $history;

    public function __construct()
    {
        $this->history = new Stack();
    }

    public function type(string $text): void
    {
        $this->history->push($this->text); // عکسِ وضعیت فعلی قبل از تغییر
        $this->text .= $text;
    }

    public function undo(): string
    {
        $this->text = $this->history->pop(); // آخرین وضعیتِ قبل از تغییر
        return $this->text;
    }

    public function text(): string
    {
        return $this->text;
    }
}

$editor = new TextEditor();
$editor->type('سلام ');
$editor->type('دنیا');
echo '   بعد از دو تایپ: «' . $editor->text() . '»' . PHP_EOL;
check('متن انباشته', $editor->text(), 'سلام دنیا');

$editor->type('!!!');
echo '   بعد از تایپ سوم: «' . $editor->text() . '»' . PHP_EOL;
echo '   undo → «' . $editor->undo() . '»' . PHP_EOL;
echo '   undo → «' . $editor->undo() . '»' . PHP_EOL;
check('دو بار undo', $editor->text(), 'سلام ');

// ================= ۲) بررسی توازن براکت کد PHP =================
echo PHP_EOL . '۲) بررسی توازن براکت (پارسر کوچک):' . PHP_EOL;

/**
 * توازن () [] {} را در کد PHP بررسی می‌کند؛ رشته‌ها و کامنت‌ها را نادیده می‌گیرد.
 */
function bracketsBalanced(string $code): bool
{
    $open = ['(' => ')', '[' => ']', '{' => '}'];
    $len = strlen($code);
    $stack = new Stack();
    $i = 0;

    while ($i < $len) {
        $ch = $code[$i];
        // رشته‌ی تک‌کوتیشن یا دابل‌کوتیشن را کامل رد کن
        if ($ch === "'" || $ch === '"') {
            $quote = $ch;
            $i++;
            while ($i < $len && $code[$i] !== $quote) {
                if ($code[$i] === '\\') {
                    $i++; // کاراکتر escape (مثل \' یا \\) را کامل رد کن
                }
                $i++;
            }
        } elseif ($ch === '/' && $i + 1 < $len && $code[$i + 1] === '/') {
            while ($i < $len && $code[$i] !== "\n") {
                $i++; // کامنت تک‌خطی
            }
        } elseif ($ch === '#') {
            while ($i < $len && $code[$i] !== "\n") {
                $i++;
            }
        } elseif ($ch === '/' && $i + 1 < $len && $code[$i + 1] === '*') {
            $i += 2;
            while ($i + 1 < $len && !($code[$i] === '*' && $code[$i + 1] === '/')) {
                $i++;
            }
            $i++; // از */ عبور کن
        } elseif (isset($open[$ch])) {
            $stack->push($ch);
        } elseif (in_array($ch, [')', ']', '}'], true)) {
            if ($stack->isEmpty()) {
                return false; // براکت بسته بدون باز
            }
            $last = $stack->pop();
            if ($open[$last] !== $ch) {
                return false; // ناهم‌خوانی نوع براکت
            }
        }
        $i++;
    }

    return $stack->isEmpty(); // اگر چیزی روی پشته ماند، براکتِ بسته جا مانده
}

$goodCode = <<<'PHP'
// نمونه‌ی سالم
$user = ['name' => "Ali (Reza)", 'tags' => ['a', 'b']];
if ($user && count($user) > 0) {
    sprintf("(%s)", $user['name']); /* کامنت ( با براکت نادیده */
}
PHP;

$badCode = <<<'PHP'
function broken($x) {
    if ($x) {
        return [$x; // ] جا مانده
}
PHP;

echo '   کد سالم:   ' . (bracketsBalanced($goodCode) ? 'متوازن ✔' : 'نامتوازن ✘') . PHP_EOL;
echo '   کد معیوب: ' . (bracketsBalanced($badCode) ? 'متوازن ✔' : 'نامتوازن ✘') . PHP_EOL;
check('کد سالم متوازن است', bracketsBalanced($goodCode), true);
check('کد معیوب شناسایی شد', bracketsBalanced($badCode), false);
check('رشته‌ی دارای براکت اثری ندارد', bracketsBalanced("echo '}';"), true);

// ================= ۳) infix → postfix + ارزیابی =================
echo PHP_EOL . '۳) تبدیل عبارت infix به postfix و ارزیابی:' . PHP_EOL;

/** اولویت عملگرها */
function precedence(string $op): int
{
    return match ($op) {
        '+', '-' => 1,
        '*', '/' => 2,
        '^' => 3,
        default => 0,
    };
}

/** الگوریتم حیاط‌دار (Shunting-yard) با پشته‌ی عملگرها */
function infixToPostfix(string $infix): string
{
    $output = [];
    $ops = new Stack();
    $tokens = preg_split('/\s+/', trim($infix)) ?: [];

    foreach ($tokens as $token) {
        if (preg_match('/^\d+$/', $token)) {
            $output[] = $token; // عملوند مستقیم به خروجی
        } elseif ($token === '(') {
            $ops->push($token);
        } elseif ($token === ')') {
            while ($ops->peek() !== '(') {
                $output[] = $ops->pop();
            }
            $ops->pop(); // خودِ ( را دور بینداز
        } else { // عملگر
            while (!$ops->isEmpty() && $ops->peek() !== '('
                && precedence((string) $ops->peek()) >= precedence($token)) {
                $output[] = $ops->pop();
            }
            $ops->push($token);
        }
    }
    while (!$ops->isEmpty()) {
        $output[] = $ops->pop();
    }
    return implode(' ', $output);
}

/** ارزیابی postfix با پشته‌ی عملوندها */
function evalPostfix(string $postfix): float
{
    $stack = new Stack();
    foreach (preg_split('/\s+/', trim($postfix)) ?: [] as $token) {
        if (preg_match('/^\d+(\.\d+)?$/', $token)) {
            $stack->push((float) $token);
        } else {
            $b = $stack->pop();
            $a = $stack->pop();
            $stack->push(match ($token) {
                '+' => $a + $b,
                '-' => $a - $b,
                '*' => $a * $b,
                '/' => $b == 0 ? throw new DivisionByZeroError('تقسیم بر صفر') : $a / $b,
                '^' => $a ** $b,
            });
        }
    }
    return $stack->pop();
}

$expressions = [
    '3 + 4 * 2' => 11,
    '( 3 + 4 ) * 2' => 14,
    '10 - 2 - 3' => 5,
    '2 ^ 3 + 1' => 9,
];

foreach ($expressions as $expr => $expected) {
    $postfix = infixToPostfix($expr);
    $value = evalPostfix($postfix);
    echo "   {$expr}  →  {$postfix}  →  {$value}" . PHP_EOL;
    check("ارزیابی {$expr}", $value, (float) $expected);
}

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo 'نتیجه: هر سه کاربرد یک الگو دارند — «برگرداندن از همان‌جایی که' . PHP_EOL;
echo 'آخرین بار بود»؛ یعنی LIFO: آخرین‌وارد، اولین‌خارج.' . PHP_EOL;
