<?php

declare(strict_types=1);

namespace Cores\Scanner;

/**
 * Finding — یک یافتهٔ ساختاری اسکنر
 */
final class Finding
{
    public function __construct(
        public readonly int $line,
        public readonly string $kind,
        public readonly string $message,
        public readonly Severity $severity = Severity::Warning,
    ) {
    }

    public function format(): string
    {
        return sprintf('%s line %4d | %-22s | %s', $this->severity->badge(), $this->line, $this->kind, $this->message);
    }
}

enum Severity: int
{
    case Critical = 1;   // ریسک امنیتی/عملکردی واقعی
    case Warning  = 2;   // باید بررسی شود
    case Info     = 3;   // پیشنهاد

    public function badge(): string
    {
        return match ($this) {
            self::Critical => '!! CRIT',
            self::Warning  => '?? WARN',
            self::Info     => '-- INFO',
        };
    }
}
