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

/** Guard توکنی — کاربر از هدر Authorization: Bearer خوانده می‌شود */
final class JwtGuard implements GuardInterface
{
    public const HEADER = 'authorization';

    public function __construct(
        private readonly JwtManager $jwt,
        private readonly UserRepository $users,
        private ?string $tokenFromRequest = null,
    ) {
    }

    /** تزریق دستی توکن (در middleware یا تست) */
    public function setToken(?string $token): void
    {
        $this->tokenFromRequest = $token;
    }

    public function user(): ?array
    {
        $token = $this->tokenFromRequest;
        if ($token === null || !$this->jwt->isValid($token)) {
            return null;
        }

        $claims = $this->jwt->parse($token);
        $userId = (int) ($claims['sub'] ?? 0);

        return $userId > 0 ? $this->users->findById($userId) : null;
    }

    /** برای API «login» یعنی صدور توکن (stateless است) */
    public function login(int $userId): void
    {
        // stateless: توکن باید از بیرون درخواست شود — این‌جا no-op
    }

    public function logout(): void
    {
        $this->tokenFromRequest = null;
    }
}
