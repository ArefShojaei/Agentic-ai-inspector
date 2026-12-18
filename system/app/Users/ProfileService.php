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

/**
 * سرویس پروفایل — منطق ویرایش اطلاعات کاربر.
 * (نمونه‌ی واقعی: صفحه‌ی Edit Profile در اینستاگرام)
 */
final class ProfileService
{
    public function __construct(
        private readonly ProfileRepositoryInterface $profiles,
        private readonly \App\Utils\Logger\Logger $logger,
    ) {
    }

    /** نمایش پروفایل یا 404 */
    public function getProfile(int $userId): array
    {
        $profile = $this->profiles->findProfile($userId);

        if ($profile === null) {
            throw new NotFoundException("User [{$userId}] not found.");
        }

        return $profile;
    }

    /**
     * به‌روزرسانی پروفایل با اعتبارسنجی.
     * bio حداکثر ۱۶۰ کاراکتر است (مثل توییتر) — منطقِ کسب‌وکار همین‌جاست.
     */
    public function updateProfile(int $userId, array $data): array
    {
        if (isset($data['bio']) && mb_strlen((string) $data['bio']) > 160) {
            throw ValidationException::withErrors([
                'bio' => ['بیوگرافی حداکثر می‌تواند ۱۶۰ کاراکتر باشد.'],
            ]);
        }

        if (isset($data['website']) && $data['website'] !== null && $data['website'] !== '') {
            if (!filter_var((string) $data['website'], FILTER_VALIDATE_URL)) {
                throw ValidationException::withErrors([
                    'website' => ['آدرس وب‌سایت معتبر نیست.'],
                ]);
            }
        }

        $this->profiles->saveProfile($userId, [
            'bio' => $data['bio'] ?? null,
            'avatar' => $data['avatar'] ?? null,
            'website' => $data['website'] ?? null,
        ]);

        $this->logger->info('Profile updated', ['user_id' => $userId]);

        return $this->getProfile($userId);
    }

    /**
     * تغییر ایمیل حساب (Account Management):
     * در سیستم واقعی یک ایمیل تأیید (Email Verification) ارسال می‌شود
     * و تغییر تا کلیک روی لینک، pending می‌ماند — رویدادش را در دمو می‌بینید.
     */
    public function changeEmail(int $userId, string $newEmail): array
    {
        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            throw ValidationException::withErrors(['email' => ['ایمیل معتبر نیست.']]);
        }

        $this->profiles->updateEmail($userId, $newEmail);
        $this->logger->info('Email change requested', ['user_id' => $userId]);

        return ['message' => 'ایمیل به‌روزرسانی شد. لطفاً صندوق ورودی را برای تأیید چک کنید.'];
    }
}
