<?php

declare(strict_types=1);

/**
 * پارسر نزول بازگشتی زبان جستجو: توکن‌ها → درخت تجزیه (یک Expression).
 *
 * گرامر:
 *   orExpr  := andExpr (OR andExpr)*        ← کمترین اولویت
 *   andExpr := primary (AND primary)*
 *   primary := '(' orExpr ')' | comparison
 *   comparison := IDENT op value              (مثل price>100000)
 *               | IDENT ':' "STRING"          (نوشتار کوتاهِ برابری: brand:"سامسونگ")
 *   value := NUMBER | "STRING"
 */
final class QueryParser
{
    private int $pos = 0;

    /** @param list<array{0: string, 1: float|string}> $tokens */
    private function __construct(private readonly array $tokens)
    {
    }

    public static function parse(string $query): Expression
    {
        $parser = new self(QueryTokenizer::tokenize($query));
        $expression = $parser->parseOr();

        if ($parser->pos < count($parser->tokens)) {
            $extra = $parser->tokens[$parser->pos][1];

            throw new InvalidArgumentException("توکن اضافه در انتهای عبارت: «{$extra}»");
        }

        return $expression;
    }

    private function peek(): ?array
    {
        return $this->tokens[$this->pos] ?? null;
    }

    private function next(): array
    {
        $token = $this->peek() ?? throw new InvalidArgumentException('عبارت جستجو ناتمام است');

        $this->pos++;

        return $token;
    }

    /** کلیدواژه‌ی AND/OR (بدون حساسیت به بزرگی/کوچکی حروف) */
    private function matchKeyword(string $keyword): bool
    {
        $token = $this->peek();

        if ($token !== null && $token[0] === 'ident' && strtoupper($token[1]) === $keyword) {
            $this->pos++;

            return true;
        }

        return false;
    }

    private function parseOr(): Expression
    {
        $parts = [$this->parseAnd()];

        while ($this->matchKeyword('OR')) {
            $parts[] = $this->parseAnd();
        }

        return count($parts) === 1 ? $parts[0] : new OrExpression($parts);
    }

    private function parseAnd(): Expression
    {
        $parts = [$this->parsePrimary()];

        while ($this->matchKeyword('AND')) {
            $parts[] = $this->parsePrimary();
        }

        return count($parts) === 1 ? $parts[0] : new AndExpression($parts);
    }

    private function parsePrimary(): Expression
    {
        // گروه‌بندی با پرانتز: اولویت‌ها را دستی عوض می‌کند
        if ($this->peek() !== null && $this->peek()[0] === 'lparen') {
            $this->next();
            $expression = $this->parseOr();
            $closing = $this->next();

            if ($closing[0] !== 'rparen') {
                throw new InvalidArgumentException('پرانتز بسته نشده است');
            }

            return $expression;
        }

        return $this->parseComparison();
    }

    private function parseComparison(): Expression
    {
        $fieldToken = $this->next();

        if ($fieldToken[0] !== 'ident') {
            throw new InvalidArgumentException('هر شرط باید با نام فیلد شروع شود (مثل price یا brand)');
        }

        $field = new FieldExpression($fieldToken[1]);

        $operatorToken = $this->next();

        // نوشتار کوتاهِ برابری: brand:"سامسونگ" — یعنی brand="سامسونگ"
        if ($operatorToken[0] === 'colon') {
            $valueToken = $this->next();

            if ($valueToken[0] !== 'string') {
                throw new InvalidArgumentException('پس از «:» باید رشته‌ی داخل نقل‌قول بیاید، مثل brand:"سامسونگ"');
            }

            return new ComparisonExpression($field, '=', new LiteralExpression($valueToken[1]));
        }

        if ($operatorToken[0] !== 'op') {
            throw new InvalidArgumentException("پس از فیلد «{$fieldToken[1]}» عملگر مقایسه (> < >= <= =) لازم است");
        }

        $valueToken = $this->peek();

        if ($valueToken === null) {
            throw new InvalidArgumentException("پس از عملگر «{$operatorToken[1]}» مقدار (عدد یا رشته‌ی نقل‌قولی) لازم است");
        }

        if ($valueToken[0] !== 'number' && $valueToken[0] !== 'string') {
            throw new InvalidArgumentException('مقدار مقایسه باید عدد یا رشته‌ی داخل نقل‌قول باشد');
        }

        $this->pos++;

        return new ComparisonExpression($field, $operatorToken[1], new LiteralExpression($valueToken[1]));
    }
}
