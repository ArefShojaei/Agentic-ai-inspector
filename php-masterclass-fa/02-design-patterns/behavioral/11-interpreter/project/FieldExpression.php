<?php

declare(strict_types=1);

/** برگ درخت: ارجاع به یک فیلد محصول (price، stock، brand و ...) */
final class FieldExpression implements Expression
{
    public function __construct(public readonly string $name)
    {
    }

    public function interpret(Product $product): int|float|string
    {
        // فهرست سفید فیلدها: کاربر نمی‌تواند به هر خاصیتی دست بزند
        return match ($this->name) {
            'title'  => $product->title,
            'brand'  => $product->brand,
            'price'  => $product->price,
            'stock'  => $product->stock,
            'rating' => $product->rating,
            default  => throw new InvalidArgumentException("فیلد ناشناخته: «{$this->name}»"),
        };
    }

    public function printTree(int $depth = 0): string
    {
        return str_repeat('    ', $depth) . "فیلد {$this->name}" . PHP_EOL;
    }
}
