<?php

/**
 * بازیابی رمز عبور (Password Reset) + تأیید دومرحله‌ای (2FA/TOTP)
 * -----------------------------------------------------------------
 * Password Reset:
 *   ۱) کاربر ایمیلش را می‌دهد → توکن یک‌بارمصرف با عمر کوتاه ساخته می‌شود
 *   ۲) لینک /reset-password?token=xxx برایش ایمیل می‌شود (اینجا فیک)
 *   ۳) با توکن معتبر می‌تواند رمز جدید ست کند
 *   امنیت: توکن hash می‌شود (اگر دیتابیس لو رفت، توکن‌ها بی‌فایده‌اند)،
 *   عمر کوتاه (۳۰ دقیقه)، و بعد از مصرف باطل.
 *
 * 2FA (TOTP):
 *   همان کد ۶ رقمی اپ‌های Google Authenticator.
 *   الگوریتم: HMAC-SHA1 بر اساس زمان (30 ثانیه) و یک Secret مشترک.
 *   سرور همان کد را می‌سازد و مقایسه می‌کند؛ حتی اگر دیتابیس لو برود،
 *   بدون گوشی کاربر وارد نمی‌شوند.
 */

declare(strict_types=1);

namespace App\Auth;

use App\Core\Exceptions\AuthenticationException;
use App\Core\Exceptions\NotFoundException;
use RuntimeException;

class PasswordResetService
{
    private const TOKEN_TTL_MINUTES = 30;

    public function __construct(
        private readonly \App\Database\Connection $connection,
        private readonly UserRepository $users,
        private readonly \App\Utils\Crypto $crypto,
    ) {
        $this->connection->execute(
            'CREATE TABLE IF NOT EXISTS password_resets (
                email VARCHAR(255),
                token_hash VARCHAR(255),
                created_at DATETIME DEFAULT (datetime(\'now\')),
                used_at DATETIME NULL
            )'
        );
    }

    /**
     * ساخت توکن ریست برای ایمیل.
     * خروجی: توکن خام (که در لینک ایمیل می‌رود) — فقط hash ذخیره می‌شود.
     */
    public function createResetToken(string $email): ?string
    {
        $user = $this->users->findByEmail($email);
        if ($user === null) {
            // برای امنیت:existence را افشا نکن؛ ولی null بده تا caller پیام عمومی بفرستد
            return null;
        }

        $token = bin2hex(random_bytes(32));

        $this->connection->execute(
            'INSERT INTO password_resets (email, token_hash) VALUES (?, ?)',
            [$email, hash('sha256', $token)]
        );

        return $token;
    }

    /** ریست رمز با توکن — اگر توکن نامعتبر/منقضی/مصرف‌شده باشد خطا */
    public function resetPassword(string $token, string $newPassword): void
    {
        $tokenHash = hash('sha256', $token);

        $row = $this->connection->selectOne(
            'SELECT email, created_at, used_at FROM password_resets
             WHERE token_hash = ? ORDER BY id DESC LIMIT 1',
            [$tokenHash]
        );

        if ($row === null || $row['used_at'] !== null) {
            throw new AuthenticationException('Reset token is invalid or already used.');
        }

        // بررسی انقضا
        $createdAt = strtotime((string) $row['created_at']);
        if ($createdAt === false || time() - $createdAt > self::TOKEN_TTL_MINUTES * 60) {
            throw new AuthenticationException('Reset token has expired.');
        }

        $user = $this->users->findByEmail((string) $row['email']);
        if ($user === null) {
            throw new NotFoundException('User not found.');
        }

        $this->users->updatePassword((int) $user['id'], \App\Utils\Crypto::hashPassword($newPassword));

        // توکن مصرف‌شده → دیگر قابل استفاده نیست
        $this->connection->execute(
            'UPDATE password_resets SET used_at = datetime(\'now\') WHERE token_hash = ?',
            [$tokenHash]
        );
    }
}
