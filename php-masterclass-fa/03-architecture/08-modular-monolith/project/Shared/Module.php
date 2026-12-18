<?php

declare(strict_types=1);

namespace Modular\Shared;

/**
 * قرارداد هر ماژول — واحد ساختاری مونولیت ماژولار.
 * هر ماژول صاحب دامنه‌ی خودش است و فقط در boot «قراردادهای عمومی»اش را
 * روی Registry ثبت می‌کند و به رویدادهای مورد نیازش مشترک می‌شود.
 */
interface Module
{
    /** نام یکتای ماژول — کلید Registry (مثل catalog) */
    public function name(): string;

    /** سیم‌کشی ماژول: ساخت سرویس‌های داخلی، expose قراردادها، subscribe رویدادها */
    public function boot(ModuleRegistry $registry): void;
}
