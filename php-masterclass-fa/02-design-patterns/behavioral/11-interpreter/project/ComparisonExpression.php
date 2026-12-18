<?php

declare(strict_types=1);

/** گره‌ی مقایسه: «فیلد عملگر مقدار» مثل price > 100000 یا brand = "سامسونگ" */
final class ComparisonExpression implements Expression
{
    public function __construct(
        public readonly FieldExpression $field,
        public readonly string $operator, // > < >= <= =
        public readonly LiteralExpression $literal,
    ) {
    }

    public function interpret(Product $product): bool
    {
        $left = $this->field->interpret($product);  // ارزش فیلد برای این محصول
        $right = $this->literal->interpret($product); // مقدار ثابت سمت راست شرط

        return match ($this->operator) {
            '>'  => $left > $right,
            '<'  => $left < $right,
            '>=' => $left >= $right,
            '<=' => $left <= $right,
            '='  => $left == $right,
            default => throw new InvalidArgumentException("عملگر مقایسه‌ی ناشناخته: «{$this->operator}»"),
        };
    }

    public function printTree(int $depth = 0): string
    {
        return str_repeat('    ', $depth) . "مقایسه ({$this->operator})" . PHP_EOL
            . $this->field->printTree($depth + 1)
            . $this->literal->printTree($depth + 1);
    }
}
