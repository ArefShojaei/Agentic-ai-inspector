<?php

declare(strict_types=1);

/**
 * شیء دامنه‌ی کاربر — کاملاً «ساده» است: نه SQL می‌داند، نه دیتابیس.
 * این تفاوت کلیدی با Active Record است: دامنه فقط داده و رفتار خودش را دارد.
 */
final class User
{
    public function __construct(
        public readonly ?int $id,
        public string $name,
        public string $email,
        public bool $isActive = true,
    ) {
    }

    /** نمایش دوستانه برای خروجی */
    public function label(): string
    {
        return sprintf(
            '#%d %s <%s>%s',
            $this->id ?? 0,
            $this->name,
            $this->email,
            $this->isActive ? '' : ' [غیرفعال]'
        );
    }
}
