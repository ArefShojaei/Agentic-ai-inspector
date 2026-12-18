<?php

declare(strict_types=1);

/** یادگار: عکس فوریِ فقط-خواندنی از وضعیت بازیکن — بدون هیچ متد تغییری */
final class PlayerMemento
{
    public function __construct(
        public readonly string $label,     // برچسب ذخیره (برای تاریخچه)
        public readonly int $hp,            // جان
        public readonly int $gold,          // سکه
        public readonly int $level,         // مرحله
        public readonly string $inventory,  // چکیده‌ی وسایل
    ) {
    }
}
