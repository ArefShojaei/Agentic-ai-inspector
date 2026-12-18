<?php

declare(strict_types=1);

/**
 * کارخانه‌ی ساده‌ی اتصال ذخیره‌سازی
 * تمام «دانستنی‌های ساخت» اینجا جمع شده: کدام درایور، چه تنظیماتی، کدام کلاس
 */
final class StorageFactory
{
    /**
     * @param array{driver: string, host?: string, database?: string,
     *              username?: string, port?: int, directory?: string} $config
     */
    public static function create(array $config): StorageConnection
    {
        // تنها نقطه‌ای که نوع درایور به کلاس مشخص ترجمه می‌شود
        return match ($config['driver']) {
            'mysql' => new MySqlConnection(
                host: $config['host'] ?? '127.0.0.1',
                database: $config['database'] ?? 'app',
                username: $config['username'] ?? 'root',
            ),
            'redis' => new RedisConnection(
                host: $config['host'] ?? '127.0.0.1',
                port: $config['port'] ?? 6379,
            ),
            'file' => new FileStorage(
                directory: $config['directory'] ?? sys_get_temp_dir(),
            ),
            default => throw new InvalidArgumentException(
                "درایور پشتیبانی نمی‌شود: {$config['driver']}"
            ),
        };
    }
}
