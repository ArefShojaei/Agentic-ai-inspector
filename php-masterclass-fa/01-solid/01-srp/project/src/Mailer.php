<?php

declare(strict_types=1);

/**
 * مسئولیت تنها: ارسال ایمیل (شبیه‌سازی).
 * عمداً final نیست تا در تستِ دستی بتوان نسخه‌ی «شبکه قطع» را جایگزین کرد.
 */
class Mailer
{
    public function send(string $to, string $subject, string $body): bool
    {
        echo "  [Mailer] ایمیل «{$subject}» به {$to} ارسال شد" . PHP_EOL;

        return true;
    }
}
