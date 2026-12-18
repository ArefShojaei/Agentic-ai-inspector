<?php

declare(strict_types=1);

/**
 * قرارداد مشترکِ برگ و شاخه (Component)
 * هر عضو منو: اسم دارد، قیمت دارد، و می‌تواند خودش را چاپ کند.
 */
interface MenuComponent
{
    public function name(): string;

    /** قیمت برای آیتم، خودش؛ برای دسته، جمع بچه‌ها */
    public function price(): int;

    /** آیتم تکی است؟ (برای شمارش در سبد) */
    public function isLeaf(): bool;

    /** رندر با تورفتگیِ سطح درخت */
    public function render(int $depth = 0): string;
}
