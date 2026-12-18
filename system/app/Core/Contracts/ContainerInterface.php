<?php

/**
 * قراردادهای مشترک برای Container (Interfaceهای اصلی)
 * -------------------------------------------------------
 * این فایل یک "قرارداد" (Contract) را تعریف می‌کند؛ یعنی اینکه هر کانتینر
 * وابستگی‌سازی‌ای باید چه متدهایی داشته باشد. کارخانه‌ی ما (Application)
 * به همین قرارداد تکیه می‌کند، نه به پیاده‌سازی خاص.
 */

declare(strict_types=1);

namespace App\Core\Contracts;

use Closure;

/**
 * همان چیزی که کانتینر باید بتواند انجام دهد.
 * (الگوی Service Container در لاراول هم دقیقاً همین متدها را دارد.)
 */
interface ContainerInterface
{
    /** یک کلاس یا شناسه را در کانتینر ثبت می‌کند (هر بار نمونه‌ی جدید) */
    public function bind(string $id, Closure|string $concrete): void;

    /** ثبت به‌صورت Singleton (همیشه همان نمونه‌ی قبلی برگردانده می‌شود) */
    public function singleton(string $id, Closure|string|null $concrete = null): void;

    /** ثبت یک نمونه‌ی از پیش ساخته‌شده */
    public function instance(string $id, mixed $object): void;

    /** آیا این شناسه در کانتینر هست؟ */
    public function has(string $id): bool;

    /** ساخت یا گرفتن نمونه از کانتینر */
    public function get(string $id): mixed;

    /** اجرای یک Closure و تزریق وابستگی‌هایش به آرگومان‌ها */
    public function call(Closure $callback, array $parameters = []): mixed;
}

/**
 * هر چیزی که "چیز قابل شناسایی" در کانتینر باشد این را پیاده می‌کند.
 * (نمونه‌ی PSR-11 برای سازگاری با استاندارد)
 */
interface ServiceProviderInterface
{
    /** ثبت سرویس‌ها در کانتینر */
    public function register(): void;

    /** پس از ثبت همه‌ی سرویس‌ها اجرا می‌شود (برای اتصال رویدادها و ...) */
    public function boot(): void;
}
