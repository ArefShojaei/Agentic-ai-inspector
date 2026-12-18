<?php

declare(strict_types=1);

/** برگ درخت: مقدار ثابت (عدد یا رشته‌ی داخل نقل‌قول) */
final class LiteralExpression implements Expression
{
    public function __construct(public readonly int|float|string $value)
    {
    }

    public function interpret(Product $product): int|float|string
    {
        return $this->value; // مقدار ثابت؛ به محصول ربطی ندارد
    }

    public function printTree(int $depth = 0): string
    {
        $value = is_string($this->value)
            ? '"' . $this->value . '"'
            : (string) $this->value;

        return str_repeat('    ', $depth) . "مقدار {$value}" . PHP_EOL;
    }
}
