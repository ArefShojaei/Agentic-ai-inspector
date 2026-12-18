<?php

declare(strict_types=1);

/** گره‌ی عملگر AND: همه‌ی زیرعبارت‌ها باید صادق باشند */
final class AndExpression implements Expression
{
    /** @param Expression[] $expressions */
    public function __construct(public readonly array $expressions)
    {
    }

    public function interpret(Product $product): bool
    {
        foreach ($this->expressions as $expression) {
            if ($expression->interpret($product) !== true) {
                return false; // اولین شرط نادرست، همه‌ی AND را نادرست می‌کند
            }
        }

        return true;
    }

    public function printTree(int $depth = 0): string
    {
        $out = str_repeat('    ', $depth) . 'AND' . PHP_EOL;

        foreach ($this->expressions as $expression) {
            $out .= $expression->printTree($depth + 1);
        }

        return $out;
    }
}
