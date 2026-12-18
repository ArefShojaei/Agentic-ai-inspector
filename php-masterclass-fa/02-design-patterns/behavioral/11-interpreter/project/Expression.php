<?php

declare(strict_types=1);

/**
 * قرارداد هر گره‌ی درخت تجزیه (AST) زبان جستجو.
 * هر گره می‌داند چطور برای «یک محصول» تفسیر شود و چطور خودش را
 * به‌شکل درختِ تورفته نمایش دهد. عملگرها (AND/OR/مقایسه) نتیجه‌ی bool
 * برمی‌گردانند؛ گره‌های برگ (فیلد/مقدار) ارزش عددی یا متنی دارند.
 */
interface Expression
{
    public function interpret(Product $product): int|float|string|bool;

    /** نمایش تورفتگیِ گره و فرزندانش */
    public function printTree(int $depth = 0): string;
}
