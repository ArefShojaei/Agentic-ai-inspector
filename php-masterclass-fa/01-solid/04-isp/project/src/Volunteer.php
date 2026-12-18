<?php

declare(strict_types=1);

/**
 * رابط ریز: داوطلب — بدون حقوق، با ثبت ساعت داوطلبانه و گواهی قدردانی.
 * «داوطلبی» قراردادِ مستقلی است؛ نه زیرمجموعه‌ی حقوق، نه مرخصی.
 */
interface Volunteer
{
    public function recordVolunteerHours(int $hours): string;

    public function appreciationCertificate(): string;
}
