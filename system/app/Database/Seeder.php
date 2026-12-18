<?php

/**
 * داده‌ی اولیه (Seeder)
 * -------------------------
 * بعد از migrate، دیتابیس را با داده‌ی واقعی نمونه پر می‌کند.
 *
 * تفاوت Seeder با Factory:
 *   Seeder = داده‌ی پایه که همه‌ی محیط‌ها لازم دارند (کاربر ادمین، دسته‌ها)
 *   Factory = داده‌ی تستی حجمی (برای dev/test؛ ۱۰۰۰ کاربر الکی)
 *
 * این seeder یک «شبکه‌ی اجتماعی نمونه» می‌سازد:
 *   ۴ کاربر (ادمین/نویسنده/دو عضو) + دسته‌ها + پست‌های منتشرشده + فالوها
 */

declare(strict_types=1);

namespace App\Database;

final class Seeder
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function run(): array
    {
        $created = ['users' => 0, 'categories' => 0, 'posts' => 0, 'follows' => 0];

        // ---------- کاربران ----------
        $users = [
            ['name' => 'مدیر سایت', 'email' => 'admin@site.dev', 'password' => 'admin1234', 'role' => 'admin'],
            ['name' => 'سارا نویسنده', 'email' => 'sara@site.dev', 'password' => 'sara12345', 'role' => 'editor'],
            ['name' => 'امیر', 'email' => 'amir@site.dev', 'password' => 'amir12345', 'role' => 'member'],
            ['name' => 'نگار', 'email' => 'negar@site.dev', 'password' => 'negar12345', 'role' => 'member'],
        ];

        $userIds = [];
        foreach ($users as $u) {
            $this->connection->execute(
                'INSERT INTO users (name, email, password, role, created_at, updated_at)
                 VALUES (?, ?, ?, ?, datetime(\'now\'), datetime(\'now\'))',
                [$u['name'], $u['email'], \App\Utils\Crypto::hashPassword($u['password']), $u['role']]
            );
            $userIds[$u['name']] = $this->connection->lastInsertId();
            $created['users']++;
        }

        // ---------- دسته‌ها ----------
        $categories = [
            ['title' => 'آموزش برنامه‌نویسی', 'slug' => 'programming', 'parent' => null],
            ['title' => 'معماری نرم‌افزار', 'slug' => 'architecture', 'parent' => null],
            ['title' => 'PHP', 'slug' => 'php', 'parent' => 'programming'],
        ];

        $catIds = [];
        foreach ($categories as $c) {
            $parentId = $c['parent'] !== null ? ($catIds[$c['parent']] ?? null) : null;
            $this->connection->execute(
                'INSERT INTO categories (title, slug, parent_id, created_at) VALUES (?, ?, ?, datetime(\'now\'))',
                [$c['title'], $c['slug'], $parentId]
            );
            $catIds[$c['title']] = $this->connection->lastInsertId();
            $created['categories']++;
        }

        // ---------- پست‌ها ----------
        $posts = [
            ['author' => 'سارا نویسنده', 'category' => 'PHP', 'title' => 'SOLID در PHP: از تئوری تا کد واقعی',
             'body' => 'پنج اصلی که کد را قابل‌نگه‌داری می‌کند: SRP، OCP، LSP، ISP و DIP. در این مقاله هرکدام را با مثال واقعی می‌بینیم.'],
            ['author' => 'سارا نویسنده', 'category' => 'معماری نرم‌افزار', 'title' => 'Service Container چطور کار می‌کند؟',
             'body' => 'قلب هر فریمورک مدرن: تزریق وابستگی، Reflection و چرخه‌ی ساخت سرویس‌ها — همان چیزی که در این پروژه از صفر ساختیم.'],
            ['author' => 'مدیر سایت', 'category' => 'آموزش برنامه‌نویسی', 'title' => 'چرا Event-Driven معماری را ساده‌تر می‌کند؟',
             'body' => 'وقتی ماژول‌ها به‌جای صدای زدنِ مستقیم همدیگر، فقط رویداد منتشر می‌کنند، هر فیچر جدید بدون دست‌زدن به کد قدیمی اضافه می‌شود.'],
        ];

        $postIds = [];
        foreach ($posts as $p) {
            $this->connection->execute(
                'INSERT INTO posts (user_id, category_id, title, slug, body, status, published_at, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, "published", datetime(\'now\'), datetime(\'now\'), datetime(\'now\'))',
                [
                    $userIds[$p['author']],
                    $catIds[$p['category']],
                    $p['title'],
                    \App\Utils\Str::slug($p['title']),
                    $p['body'],
                ]
            );
            $postIds[$p['title']] = $this->connection->lastInsertId();
            $created['posts']++;
        }

        // ---------- فالوها ----------
        $follows = [
            ['امیر', 'سارا نویسنده'],
            ['نگار', 'سارا نویسنده'],
            ['امیر', 'مدیر سایت'],
        ];

        foreach ($follows as [$follower, $following]) {
            $this->connection->execute(
                'INSERT OR IGNORE INTO follows (follower_id, following_id, created_at) VALUES (?, ?, datetime(\'now\'))',
                [$userIds[$follower], $userIds[$following]]
            );
            $created['follows']++;
        }

        return $created;
    }
}
