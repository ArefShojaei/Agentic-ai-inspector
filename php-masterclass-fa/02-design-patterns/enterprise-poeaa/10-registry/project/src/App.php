<?php

declare(strict_types=1);

/**
 * اپلیکیشن — هیچ وابستگی‌ای از سازنده نمی‌گیرد؛
 * Config و Db و Logger را در لحظه‌ی ساخت از Registry برمی‌دارد.
 */
final class App
{
    private readonly Config $config;
    private readonly Db $db;
    private readonly Logger $logger;

    public function __construct()
    {
        // برداشتن وابستگی‌های پرمصرف از Registry (بدون تزریق از سازنده)
        $this->config = Registry::get('config', 'app');
        $this->db = Registry::get('db', 'primary');
        $this->logger = Registry::get('log', 'default');
    }

    /** اجرای یک سناریوی کوچک: دو کوئری + لاگ */
    public function run(): string
    {
        $appName = $this->config->get('app_name', 'بدون‌نام');
        $this->db->query('SELECT * FROM products');
        $this->db->query('SELECT * FROM orders');
        $this->logger->info("اپ «{$appName}» کارش تمام شد");

        return $appName;
    }
}
