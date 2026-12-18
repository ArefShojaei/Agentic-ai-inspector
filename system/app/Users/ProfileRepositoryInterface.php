<?php

/**
 * ماژول کاربران (Users) — الگوی Repository + Service
 * ------------------------------------------------------
 * سه لایه‌ی جداسازی مسئولیت (نمونه‌ی واقعی SRP):
 *
 *   UserProfileRepository → فقط SQL (دسترسی به داده)
 *   ProfileService        → فقط منطق کسب‌وکار (ولیدیشن، قوانین)
 *   Controller (در دمو)   → فقط HTTP (فراخوانی سرویس)
 *
 * چرا Repository وقتی Model داریم؟
 *   Model (Active Record) برای CRUD ساده خوب است؛
 *   ولی Repository: تست‌پذیر (interface را mock کن)،
 *   قابل تعویض (SQLite → MongoDB بدون تغییر سرویس) و مرز واضح دارد.
 *
 * موجودیت‌های این ماژول: Profile, Account, Follow
 */

declare(strict_types=1);

namespace App\Users;

use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
use App\Database\Connection;

/** قرارداد مخزن پروفایل — سرویس به این تکیه می‌کند نه به SQL (DIP) */
interface ProfileRepositoryInterface
{
    public function findProfile(int $userId): ?array;

    public function saveProfile(int $userId, array $data): void;

    public function updateEmail(int $userId, string $email): void;
}
