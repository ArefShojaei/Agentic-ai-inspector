<?php

declare(strict_types=1);

/**
 * دموی مینیمال سه نوع Lazy Load در یک فایل:
 *  ۱. Lazy Initialization  ۲. Value Holder  ۳. Virtual Proxy
 */

// ---------- ۱) Lazy Initialization: چک null و لود با اولین دسترسی ----------
final class Settings
{
    /** @var array<string, mixed>|null */
    private ?array $data = null; // تا وقتی null است، یعنی هنوز لود نشده

    /** @return array<string, mixed> */
    public function data(): array
    {
        return $this->data ??= $this->loadFromFile(); // فقط بار اول می‌خواند
    }

    /** @return array<string, mixed> */
    private function loadFromFile(): array
    {
        echo "  [Lazy Init] فایل تنظیمات «خوانده شد»!\n"; // این فقط یک بار چاپ می‌شود

        return ['debug' => true, 'lang' => 'fa'];
    }
}

// ---------- ۲) Value Holder: نگه‌دارنده‌ی عمومی با لودر ----------
final class Holder
{
    private mixed $value = null;
    private bool $loaded = false;

    public function __construct(private readonly Closure $loader)
    {
    }

    public function get(): mixed
    {
        if (!$this->loaded) {
            $this->value = ($this->loader)();
            $this->loaded = true;
        }

        return $this->value;
    }
}

// ---------- ۳) Virtual Proxy: همان اینترفیس، بارگذاری پشت صحنه ----------
interface FileView
{
    public function content(): string;
}

final class RealFile implements FileView
{
    public function __construct(private readonly string $content)
    {
    }

    public function content(): string
    {
        return $this->content;
    }
}

final class FileProxy implements FileView
{
    private ?FileView $real = null;

    public function __construct(private readonly string $path)
    {
    }

    public function content(): string
    {
        echo "  [Virtual Proxy] فایل «{$this->path}» فقط الان لود شد!\n";

        $this->real ??= new RealFile("محتوای {$this->path}");

        return $this->real->content();
    }
}

// ----- اجرای دمو -----
echo "۱) Lazy Initialization:\n";
$settings = new Settings();
$settings->data(); // لود می‌شود
$settings->data(); // دیگر «فایل خوانده شد» چاپ نمی‌شود

echo "۲) Value Holder:\n";
$holder = new Holder(static function (): string {
    echo "  [Value Holder] مقدار فقط الان ساخته شد!\n";

    return 'نتیجه‌ی گران‌قیمت';
});
echo '  مقدار: ' . $holder->get() . "\n";
echo '  دوباره: ' . $holder->get() . " (بدون ساخت مجدد)\n";

echo "۳) Virtual Proxy:\n";
$file = new FileProxy('report.txt');
echo '  پراکسی ساخته شد؛ فایل هنوز لود نشده (هیچ خروجی بالاتر از این خط از فایل نیست)\n';
echo '  content(): ' . $file->content() . "\n";
echo '  دوباره content(): ' . $file->content() . " (بدون لود مجدد)\n";
