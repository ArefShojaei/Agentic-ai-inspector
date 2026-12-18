<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی ناظر (Observer)
 * موضوع (Subject) به تغییراتش خبر می‌دهد؛ ناظرها خودشان داوطلبانه گوش می‌دهند.
 * اجرا: php example/example.php
 */

/** ناظر: هرکس این قرارداد را پیاده کند، خبر تغییرات را می‌گیرد */
interface Observer
{
    public function update(string $event, string $data): void;
}

/** موضوع: خبررسانِ تغییرات */
final class Subject
{
    /** @var Observer[] */
    private array $observers = [];

    public function attach(Observer $observer): void
    {
        $this->observers[] = $observer;
    }

    public function detach(Observer $observer): void
    {
        // حذف با مقایسه‌ی شناسه‌ی آبجکت
        $this->observers = array_filter(
            $this->observers,
            static fn (Observer $o) => $o !== $observer,
        );
    }

    public function notify(string $event, string $data): void
    {
        foreach ($this->observers as $observer) {
            $observer->update($event, $data);
        }
    }
}

// دو ناظر مستقل که هیچ از هم خبر ندارند
final class Logger implements Observer
{
    public function update(string $event, string $data): void
    {
        echo "  [لاگ] {$event}: {$data}", PHP_EOL;
    }
}

final class Alarm implements Observer
{
    public function update(string $event, string $data): void
    {
        echo "  [آژیر] {$event}! '{$data}' رخ داد.", PHP_EOL;
    }
}

// ----------------- اجرا -----------------

$subject = new Subject();
$logger = new Logger();
$alarm = new Alarm();

$subject->attach($logger);
$subject->attach($alarm);

echo 'هر دو ناظر فعال‌اند:', PHP_EOL;
$subject->notify('حجم فروش', 'ماهانه ۱۲۰ میلیون تومان');

$subject->detach($alarm);
echo 'بعد از حذف آژیر:', PHP_EOL;
$subject->notify('حجم فروش', 'ماهانه ۱۳۰ میلیون تومان');
