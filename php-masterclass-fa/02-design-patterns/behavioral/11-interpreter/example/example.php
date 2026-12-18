<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی مفسر (Interpreter)
 * ماشین‌حساب عبارات ریاضی: توکنایزر + پارسر نزول بازگشتی + AST با متد interpret.
 * اولویت عملگرها و پرانتز — بدون هیچ eval().
 *
 * گرامر:
 *   expression := term   (('+' | '-') term)*     ← اولویت پایین‌تر
 *   term       := factor (('*' | '/') factor)*   ← اولویت بالاتر
 *   factor     := NUMBER | '(' expression ')' | '-' factor
 *
 * اجرا: php example/example.php
 */

/** گره‌ی درخت نحو انتزاعی (AST): هر گره خودش می‌داند چطور تفسیر شود */
interface Expression
{
    public function interpret(): float;

    /** نمایش تورفتگیِ درخت — خودِ گره و فرزندانش */
    public function printTree(int $depth = 0): string;
}

/** برگ درخت: عدد */
final class NumberExpression implements Expression
{
    public function __construct(public readonly float $value)
    {
    }

    public function interpret(): float
    {
        return $this->value; // عدد، نتیجه‌ی خودش است
    }

    public function printTree(int $depth = 0): string
    {
        return str_repeat('    ', $depth) . format_number($this->value) . PHP_EOL;
    }
}

/** گره‌ی داخلی: عملگر دودویی روی دو زیرعبارت */
final class BinaryExpression implements Expression
{
    public function __construct(
        public readonly string $operator,
        public readonly Expression $left,
        public readonly Expression $right,
    ) {
    }

    public function interpret(): float
    {
        // تفسیر بازگشتی: اول فرزندان، بعد اعمال عملگر روی نتایج‌شان
        $left = $this->left->interpret();
        $right = $this->right->interpret();

        return match ($this->operator) {
            '+' => $left + $right,
            '-' => $left - $right,
            '*' => $left * $right,
            '/' => $left / $right, // تقسیم بر صفر: DivisionByZeroError خود PHP
        };
    }

    public function printTree(int $depth = 0): string
    {
        return str_repeat('    ', $depth) . $this->operator . PHP_EOL
            . $this->left->printTree($depth + 1)
            . $this->right->printTree($depth + 1);
    }
}

/** نمایش عدد بدون اعشارِ اضافی (۲ به‌جای 2.0) */
function format_number(float $number): string
{
    return $number == (int) $number ? (string) (int) $number : (string) $number;
}

/**
 * توکنایزر: رشته‌ی خام → فهرست توکن‌ها [نوع, مقدار]
 * انواع: num / op / lparen / rparen
 *
 * @return list<array{0: string, 1: float|string}>
 */
function tokenize(string $input): array
{
    $tokens = [];
    $length = strlen($input);
    $i = 0;

    while ($i < $length) {
        $ch = $input[$i];

        if (ctype_space($ch)) {
            $i++;
            continue;
        }

        if (str_contains('+-*/', $ch)) {
            $tokens[] = ['op', $ch];
            $i++;
            continue;
        }

        if ($ch === '(') {
            $tokens[] = ['lparen', $ch];
            $i++;
            continue;
        }

        if ($ch === ')') {
            $tokens[] = ['rparen', $ch];
            $i++;
            continue;
        }

        // عدد صحیح یا اعشاری (۲.۵ یا 100)
        if (ctype_digit($ch) || $ch === '.') {
            $j = $i;
            while ($j < $length && (ctype_digit($input[$j]) || $input[$j] === '.')) {
                $j++;
            }
            $tokens[] = ['num', (float) substr($input, $i, $j - $i)];
            $i = $j;
            continue;
        }

        throw new InvalidArgumentException("کاراکتر ناشناخته در عبارت: «{$ch}»");
    }

    return $tokens;
}

/** پارسر نزول بازگشتی: توکن‌ها → AST (یک شیء Expression) */
final class Parser
{
    private int $pos = 0;

    /** @param list<array{0: string, 1: float|string}> $tokens */
    private function __construct(private readonly array $tokens)
    {
    }

    public static function parse(string $input): Expression
    {
        return (new self(tokenize($input)))->parseExpression();
    }

    private function peek(): ?array
    {
        return $this->tokens[$this->pos] ?? null;
    }

    private function isOp(string $operator): bool
    {
        $token = $this->peek();

        return $token !== null && $token[0] === 'op' && $token[1] === $operator;
    }

    private function next(): array
    {
        $token = $this->peek() ?? throw new InvalidArgumentException('عبارت ناتمام است');

        $this->pos++;

        return $token;
    }

    /** expression: جمع و تفریق — دیرتر می‌بندد، پس اولویت کمتری دارد */
    private function parseExpression(): Expression
    {
        $node = $this->parseTerm();

        while ($this->isOp('+') || $this->isOp('-')) {
            $operator = $this->next()[1];
            $node = new BinaryExpression($operator, $node, $this->parseTerm());
        }

        return $node;
    }

    /** term: ضرب و تقسیم — زودتر می‌بندد، پس اولویت بیشتری دارد */
    private function parseTerm(): Expression
    {
        $node = $this->parseFactor();

        while ($this->isOp('*') || $this->isOp('/')) {
            $operator = $this->next()[1];
            $node = new BinaryExpression($operator, $node, $this->parseFactor());
        }

        return $node;
    }

    /** factor: عدد، پرانتز، یا منفیِ یکانی */
    private function parseFactor(): Expression
    {
        $token = $this->next();

        if ($token[0] === 'num') {
            return new NumberExpression($token[1]);
        }

        if ($token[0] === 'lparen') {
            $node = $this->parseExpression();
            $closing = $this->next();

            if ($closing[0] !== 'rparen') {
                throw new InvalidArgumentException('پرانتز بسته نشده است');
            }

            return $node;
        }

        // منفی یکانی: −x همان 0 − x است
        if ($token[0] === 'op' && $token[1] === '-') {
            return new BinaryExpression('-', new NumberExpression(0.0), $this->parseFactor());
        }

        $found = is_string($token[1]) ? $token[1] : format_number($token[1]);

        throw new InvalidArgumentException("توکن غیرمنتظره در عبارت: «{$found}»");
    }
}

// ----------------- اجرا -----------------

$expressions = [
    '2 + 3 * 4',        // اولویت ضرب: 14 نه 20
    '(2 + 3) * 4',      // پرانتز اولویت را عوض می‌کند: 20
    '10 - 4 / 2',       // تقسیم قبل از تفریق: 8
    '2.5 * (1 + 0.4)',  // اعشار و پرانتز: 3.5
    '-3 + 5 * 2',       // منفی یکانی: 7
];

foreach ($expressions as $source) {
    $ast = Parser::parse($source);

    echo 'عبارت: ', $source, PHP_EOL;
    echo 'درخت تجزیه:', PHP_EOL;
    echo $ast->printTree();
    echo 'نتیجه‌ی تفسیر: ', format_number($ast->interpret()), PHP_EOL, PHP_EOL;
}

// گرامرِ سخت‌گیر: عبارت خراب، پیام واضح می‌دهد نه نتیجه‌ی خاموشِ غلط
try {
    Parser::parse('2 +');
} catch (InvalidArgumentException $e) {
    echo 'نمونه‌ی خطای گرامری: ', $e->getMessage(), PHP_EOL;
}
