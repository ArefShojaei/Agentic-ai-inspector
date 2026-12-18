<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Facade (نما)
 * زیرسیستم پیچیده (CPU/حافظه/دیسک) پشت یک درِ ساده: Computer::start()
 * اجرا: php example/facade.php
 */

// ---- زیرسیستم ۱: پردازنده ----
final class Cpu
{
    public function freeze(): void
    {
        echo '  ⚙ پردازنده: حالت انجماد (freeze) فعال شد', PHP_EOL;
    }

    public function jump(int $address): void
    {
        echo "  ⚙ پردازنده: پرش به آدرس بوت {$address}", PHP_EOL;
    }

    public function execute(): void
    {
        echo '  ⚙ پردازنده: اجرای دستورات بوت‌لودر', PHP_EOL;
    }
}

// ---- زیرسیستم ۲: حافظه ----
final class Memory
{
    public function load(int $address, string $data): void
    {
        echo "  🧠 حافظه: «{$data}» در آدرس {$address} بارگذاری شد", PHP_EOL;
    }
}

// ---- زیرسیستم ۳: دیسک ----
final class HardDrive
{
    public function read(int $lba, int $size): string
    {
        echo "  💾 دیسک: خواندن {$size} بایت از سکتور {$lba}", PHP_EOL;

        return 'بوت‌لودر GRUB';
    }
}

// ---- فاساد: تنها چیزی که مشتری می‌بیند ----
final class Computer
{
    public function __construct(
        private readonly Cpu $cpu = new Cpu(),
        private readonly Memory $memory = new Memory(),
        private readonly HardDrive $disk = new HardDrive(),
    ) {
    }

    /** دکمه‌ی روشن — همه‌ی هماهنگیِ زیرسیستم‌ها اینجاست */
    public function start(): void
    {
        $this->cpu->freeze();
        $this->memory->load(0x00, $this->disk->read(0, 1024));
        $this->cpu->jump(0x00);
        $this->cpu->execute();
    }
}

// ---- کد مشتری: یک خط! از CPU و حافظه و ترتیب بوت خبر ندارد ----
$computer = new Computer();
echo 'دکمه‌ی روشن زده شد:', PHP_EOL;
$computer->start();
echo 'سیستم بالا آمد — مشتی کد برای مشتری، ارکستر کامل پشت صحنه.', PHP_EOL;
