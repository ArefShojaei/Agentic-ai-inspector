<?php

/**
 * احراز هویت (Authentication Manager)
 * ---------------------------------------
 * «تو کیستی؟» — دو Guard (محافظ) برای دو سناریو:
 *
 *   SessionGuard → برای وب‌سایت‌ها (لاگین با کوکی سشن)
 *   JwtGuard     → برای APIها (توکن در هدر Authorization)
 *
 * AuthService منطق مشترک (register/login/logout) را نگه می‌دارد و
 * بسته به شرایط، از Guard مناسب می‌پرسد: «کاربر فعلی کیست؟»
 *
 * نکته‌ی SOLID:
 *   GuardInterface را ببین: افزودن OAuth2/Guard جدید فقط یک کلاس است؛
 *   AuthService و کنترلرها حتی نمی‌فهمند (LSP).
 */

declare(strict_types=1);

namespace App\Auth;

use App\Core\Application;
use App\Core\Exceptions\AuthenticationException;
use App\Utils\Logger\Logger;

/**
 * سرویس اصلی احراز هویت — اعمالregister/login/logout + guard جاری
 */
final class AuthService
{
    public function __construct(
        private readonly GuardInterface $guard,
        private readonly UserRepository $users,
        private readonly RateLimiter $limiter,
        private readonly Logger $logger,
    ) {
    }

    /**
     * ثبت‌نام کاربر جدید.
     * رمز هرگز خام ذخیره نمی‌شود — hash می‌شود.
     */
    public function register(string $name, string $email, string $password, string $role = 'member'): array
    {
        $user = [
            'id' => $this->users->create($name, $email, \App\Utils\Crypto::hashPassword($password), $role),
            'name' => $name,
            'email' => $email,
            'role' => $role,
        ];

        $this->logger->info('User registered', ['user_id' => $user['id']]);

        return $user;
    }

    /**
     * ورود با ایمیل و رمز.
     * نکات امنیتی:
     *   - Rate limit روی (ایمیل + IP) قبل از هر چیز
     *   - پیام خطا یکسان برای «ایمیل اشتباه» و «رمز اشتباه»
     *     (تا مهاجم نفهمد کدام فیلد لو رفته)
     */
    public function login(string $email, string $password, string $ip = 'cli'): array
    {
        // ۵ تلاش در هر دقیقه
        $this->limiter->hit("login:{$email}:{$ip}", 5, 60);

        $user = $this->users->findByEmail($email);

        if ($user === null || !\App\Utils\Crypto::verifyPassword($password, (string) $user['password'])) {
            $this->logger->warning('Failed login attempt', ['email' => $email, 'ip' => $ip]);
            throw new AuthenticationException('Email or password is incorrect.');
        }

        // موفق → شمارنده را پاک کن (کاربر درست را قفل نکن)
        $this->limiter->clear("login:{$email}:{$ip}");

        $this->guard->login((int) $user['id']);
        $this->logger->info('User logged in', ['user_id' => $user['id']]);

        return $user;
    }

    /** خروج */
    public function logout(): void
    {
        $user = $this->guard->user();
        $this->guard->logout();

        if ($user !== null) {
            $this->logger->info('User logged out', ['user_id' => $user['id']]);
        }
    }

    /** کاربر فعلی (مستقیم از Guard) */
    public function user(): ?array
    {
        return $this->guard->user();
    }

    public function check(): bool
    {
        return $this->guard->user() !== null;
    }

    /** کاربر فعلی یا خطای 401 (برای کنترلرهایی که حتماً لاگین می‌خواهند) */
    public function userOrFail(): array
    {
        $user = $this->guard->user();
        if ($user === null) {
            throw new AuthenticationException();
        }
        return $user;
    }
}
