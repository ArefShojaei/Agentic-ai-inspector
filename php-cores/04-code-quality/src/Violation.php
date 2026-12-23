<?php

declare(strict_types=1);

namespace Cores\Quality;

/**
 * یک یافته — خط، قاعده، پیام، شدت
 */
final class Violation
{
    public function __construct(
        public readonly int $line,
        public readonly string $rule,
        public readonly string $message,
        public readonly Severity $severity = Severity::Warning,
    ) {
    }

    public function format(): string
    {
        return sprintf(
            '%s line %4d | %s | %s',
            $this->severity->badge(),
            $this->line,
            $this->rule,
            $this->message,
        );
    }
}

enum Severity: int
{
    case Error   = 1;   // CI باید بشکند
    case Warning = 2;   // باید اصلاح شود اما CI می‌گذرد
    case Info    = 3;   // پیشنهاد بهبود

    public function badge(): string
    {
        return match ($this) {
            self::Error   => '✘ ERR ',
            self::Warning => '⚠ WARN',
            self::Info    => '· INFO',
        };
    }
}
