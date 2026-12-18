<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Factory Method (متد کارخانه)
 * اجرا: php example/factory_method.php
 */

// ---- محصول (Product) ----
interface Transport
{
    public function deliver(string $package): string;
}

final class Truck implements Transport
{
    public function deliver(string $package): string
    {
        return "با کامیون روی جاده: {$package}";
    }
}

final class Ship implements Transport
{
    public function deliver(string $package): string
    {
        return "با کشتی روی دریا: {$package}";
    }
}

// ---- خالق (Creator) ----
abstract class Logistics
{
    /** متد کارخانه: تعریف ساخت در والد، تصمیم در فرزند */
    abstract protected function createTransport(): Transport;

    /** منطق اصلیِ حمل‌ونقل مستقل از نوع وسیله است — دقت کن new اینجا نیست */
    public function ship(string $package): string
    {
        $transport = $this->createTransport();

        return 'برچسب صادر شد → ' . $transport->deliver($package);
    }
}

// ---- خالق‌های مشخص (Concrete Creators) ----
final class RoadLogistics extends Logistics
{
    protected function createTransport(): Transport
    {
        return new Truck();
    }
}

final class SeaLogistics extends Logistics
{
    protected function createTransport(): Transport
    {
        return new Ship();
    }
}

// ---- کد مشتری: با خالق کار می‌کند، نه با محصول ----
echo (new RoadLogistics())->ship('جعبه کتاب'), PHP_EOL;
echo (new SeaLogistics())->ship('کانتینر لباس'), PHP_EOL;
