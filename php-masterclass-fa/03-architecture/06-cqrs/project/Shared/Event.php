<?php

declare(strict_types=1);

namespace Cqrs\Shared;

/**
 * قرارداد هر رویداد دامنه‌ای — قلب مشترک Write/Read side.
 */
interface Event
{
    /** شناسه‌ی aggregate که رویداد درباره‌ی آن است */
    public function aggregateId(): string;

    /** زمان وقوع (ISO) */
    public function occurredOn(): string;

    /** عنوان فارسی برای چاپ در لاگ */
    public function label(): string;
}
