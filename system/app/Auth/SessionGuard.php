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

/** Guard سشنی — کاربر از $_SESSION خوانده می‌شود */
final class SessionGuard implements GuardInterface
{
    public function __construct(
        private readonly SessionManager $session,
        private readonly UserRepository $users,
    ) {
    }

    public function user(): ?array
    {
        $userId = $this->session->userId();
        if ($userId === null) {
            return null;
        }
        return $this->users->findById($userId);
    }

    public function login(int $userId): void
    {
        $this->session->loginUser($userId);
    }

    public function logout(): void
    {
        $this->session->logoutUser();
    }
}
