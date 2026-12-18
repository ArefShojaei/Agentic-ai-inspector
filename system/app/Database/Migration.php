<?php

/**
 * سیستم Migration (مهاجرت‌های دیتابیس)
 * ------------------------------------------
 * «نسخه‌بندی ساختار دیتابیس» — همگام با کد.
 *
 * سناریوی واقعی:
 *   یک ستون جدید (bio) به جدول users اضافه کردی؛ حالا چه؟
 *   روی لپ‌تاپت جدول را دستی می‌سازی؟ روی سرور چی؟ روی سرور هم‌تیمی‌ها؟
 *
 * راه‌حل: هر تغییر ساختاری یک «Migration» است — یک کلاس با دو متد:
 *   up()   → اجرای تغییر (CREATE TABLE / ALTER ...)
 *   down() → بازگشت تغییر (DROP / ...)
 *
 * Migrator جدول migrations را نگه می‌دارد تا بداند کدام‌ها اجرا شده‌اند.
 *
 * اجرا: php console migrate  → همه‌ی migrationهای اجرانشده اجرا می‌شوند
 * بازگشت: php console migrate:rollback → آخرین batch برمی‌گردد
 */

declare(strict_types=1);

namespace App\Database;

use RuntimeException;

/**
 * کمکی برای نوشتن migrationهای تمیز.
 * فایل migration این را return می‌کند:
 *
 *   return Migration::define('create_posts_table', function (Schema $schema) {
 *       $schema->create('posts', function (Blueprint $t) { ... });
 *   }, function (Schema $schema) {
 *       $schema->drop('posts');
 *   });
 */
final class Migration
{
    private function __construct(
        public readonly string $name,
        private readonly \Closure $up,
        private readonly \Closure $down,
    ) {
    }

    public static function define(string $name, \Closure $up, ?\Closure $down = null): self
    {
        return new self($name, $up, $down ?? static fn(Schema $schema): null => null);
    }

    public function up(): void
    {
        ($this->up)($this->schema());
    }

    public function down(): void
    {
        ($this->down)($this->schema());
    }

    private function schema(): Schema
    {
        // Schema از Application گرفته می‌شود تا با همان Connection کار کند
        return \App\Core\Application::getInstance()->get('db.schema');
    }
}
