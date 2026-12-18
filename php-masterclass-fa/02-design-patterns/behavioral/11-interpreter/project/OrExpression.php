<?php

declare(strict_types=1);

/** گره‌ی عملگر OR: دست‌کم یک زیرعبارت صادق باشد کافی است */
final class OrExpression implements Expression
{
    /** @param Expression[] $expressions */
    public function __construct(public readonly array $expressions)
    {
    }

    public function interpret(Product $product): bool
    {
        foreach ($this->expressions as $expression) {
            if ($expression->interpret($product) === true) {
                return true; // اولین شرط درست، همه‌ی OR را درست می‌کند
            }
        }

        return false;
    }

    public function printTree(int $depth = 0): string
    {
        $out = str_repeat('    ', $depth) . 'OR' . PHP_EOL;

        foreach ($this->expressions as $expression) {
            $out .= $expression->printTree($depth + 1);
        }

        return $out;
    }
}
