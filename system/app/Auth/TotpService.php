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

/**
 * احراز هویت دومرحله‌ای (TOTP - Time-based One-Time Password)
 * RFC 6238 — همان الگوریتم Google Authenticator.
 */
final class TotpService
{
    private const PERIOD = 30;       // هر ۳۰ ثانیه یک کد
    private const DIGITS = 6;        // کد ۶ رقمی

    /**
     * ساخت Secret برای کاربر جدید (Base32).
     * این راز در اپ Authenticator اسکن/وارد می‌شود.
     */
    public static function generateSecret(): string
    {
        $raw = random_bytes(20);
        return self::base32Encode($raw);
    }

    /**
     * ساخت otpauth:// URL برای QR Code (اسکن با اپ).
     * otpauth://totp/MySite:user@x.com?secret=XXX&issuer=MySite
     */
    public static function provisioningUri(string $secret, string $accountName, string $issuer = 'PHP System Library'): string
    {
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&period=%d',
            rawurlencode($issuer),
            rawurlencode($accountName),
            $secret,
            rawurlencode($issuer),
            self::PERIOD
        );
    }

    /**
     * تولید کد فعلی برای یک Secret.
     * counter = تعداد پنجره‌های ۳۰ثانیه‌ای از epoch
     */
    public static function code(string $secret, ?int $timeSlice = null): string
    {
        $timeSlice ??= intdiv(time(), self::PERIOD);
        $binaryKey = self::base32Decode($secret);

        // counter به ۸ بایت big-endian
        $counter = pack('N2', 0, $timeSlice);

        $hash = hash_hmac('sha1', $counter, $binaryKey, true);

        // Dynamic Truncation طبق RFC 4226
        $offset = ord($hash[19]) & 0x0F;
        $value = (
            ((ord($hash[$offset]) & 0x7F) << 24)
            | (ord($hash[$offset + 1]) << 16)
            | (ord($hash[$offset + 2]) << 8)
            | ord($hash[$offset + 3])
        ) % (10 ** self::DIGITS);

        return str_pad((string) $value, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /**
     * بررسی کد واردشده؛
     * ± یک پنجره تحمل دارد (ساعت گوشی چند ثانیه اختلاف دارد).
     */
    public static function verify(string $secret, string $code): bool
    {
        $currentSlice = intdiv(time(), self::PERIOD);

        foreach ([$currentSlice, $currentSlice - 1, $currentSlice + 1] as $slice) {
            if (hash_equals(self::code($secret, $slice), $code)) {
                return true;
            }
        }

        return false;
    }

    // ---------------- Base32 (الزامات TOTP) ----------------

    private const BASE32_CHARS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private static function base32Encode(string $bytes): string
    {
        $result = '';
        $buffer = 0;
        $bits = 0;

        foreach (str_split($bytes) as $byte) {
            $buffer = ($buffer << 8) | ord($byte);
            $bits += 8;
            while ($bits >= 5) {
                $result .= self::BASE32_CHARS[($buffer >> ($bits - 5)) & 31];
                $bits -= 5;
            }
        }
        if ($bits > 0) {
            $result .= self::BASE32_CHARS[($buffer << (5 - $bits)) & 31];
        }

        return $result;
    }

    private static function base32Decode(string $encoded): string
    {
        $encoded = strtoupper(preg_replace('/[^A-Z2-7]/', '', $encoded) ?? '');
        $result = '';
        $buffer = 0;
        $bits = 0;

        foreach (str_split($encoded) as $char) {
            $position = strpos(self::BASE32_CHARS, $char);
            if ($position === false) {
                throw new RuntimeException("Invalid Base32 character: {$char}");
            }
            $buffer = ($buffer << 5) | $position;
            $bits += 5;
            if ($bits >= 8) {
                $result .= chr(($buffer >> ($bits - 8)) & 255);
                $bits -= 8;
            }
        }

        return $result;
    }
}
