<?php

declare(strict_types=1);

require_once __DIR__ . '/Workable.php';
require_once __DIR__ . '/Volunteer.php';

/**
 * عضو داوطلب: کار و ساعتِ داوطلبانه دارد؛ نه حقوق، نه مرخصی.
 * فقط همین دو رابط را پیاده می‌کند — و همین کافی است.
 */
final class VolunteerMember implements Workable, Volunteer
{
    private int $volunteerHours = 0;

    public function __construct(private readonly string $name)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function performTask(string $task, int $hours): string
    {
        return "داوطلب {$this->name} در «{$task}» کمک کرد ({$hours} ساعت)";
    }

    public function recordVolunteerHours(int $hours): string
    {
        $this->volunteerHours += $hours;

        return "ساعت داوطلبانه‌ی {$this->name}: {$this->volunteerHours} ساعت ثبت شد";
    }

    public function appreciationCertificate(): string
    {
        return "گواهی قدردانی برای {$this->name} ({$this->volunteerHours} ساعت داوطلبانه) صادر شد";
    }
}
