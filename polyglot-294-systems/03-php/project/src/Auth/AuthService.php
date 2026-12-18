<?php

declare(strict_types=1);

namespace Mini\Auth;

use Mini\Core\{AuthError, ConflictError, ForbiddenError};

/**
 * Authentication (#21) + Login/Logout (#23/#25) + Token Manager (#28)
 * Role (#35) + Permission (#36) + Policy (#37) + Gate (#38)
 *
 * طبق فایل زمینه: Authentication = «تو کی هستی؟» / Authorization = «چه کاری مجازی؟»
 */
final class AuthService
{
    /** @var array<string, array> email → user (با hash) */
    private array $users = [];
    /** @var array<string, array> token → session */
    private array $sessions = [];

    public function register(string $name, string $email, string $password, string $role = 'reader'): array
    {
        if (isset($this->users[$email])) {
            throw new ConflictError('این ایمیل قبلاً ثبت شده است');
        }
        $this->users[$email] = [
            'id' => count($this->users) + 1,
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'hash' => password_hash($password, PASSWORD_DEFAULT),   // bcrypt
        ];
        return $this->public($this->users[$email]);
    }

    public function login(string $email, string $password): array
    {
        $u = $this->users[$email] ?? null;
        if ($u === null || !password_verify($password, $u['hash'])) {
            throw new AuthError('ایمیل یا رمز عبور اشتباه است');
        }
        $token = bin2hex(random_bytes(24));
        $this->sessions[$token] = [
            'userId' => $u['id'],
            'csrfToken' => bin2hex(random_bytes(8)),               // CSRF Protection (#40)
            'createdAt' => time(),
        ];
        return ['token' => $token, 'csrfToken' => $this->sessions[$token]['csrfToken'], 'user' => $this->public($u)];
    }

    public function logout(string $token): bool
    {
        if (!isset($this->sessions[$token])) return false;
        unset($this->sessions[$token]);
        return true;
    }

    /** @return array<string, mixed>|null کاربر از روی توکن */
    public function check(?string $token): ?array
    {
        if ($token === null || !isset($this->sessions[$token])) return null;
        $id = $this->sessions[$token]['userId'];
        foreach ($this->users as $u) {
            if ($u['id'] === $id) return $this->public($u);
        }
        return null;
    }

    /** نشست فعلی — برای csrf middleware */
    public function sessionByToken(?string $token): ?array
    {
        if ($token === null || !isset($this->sessions[$token])) return null;
        return $this->sessions[$token];
    }

    public function all(): array
    {
        return array_map(fn (array $u): array => $this->public($u), array_values($this->users));
    }

    private function public(array $u): array
    {
        unset($u['hash']);      // هرگز hash بیرون نرود
        return $u;
    }
}

/** Role → Permissions (#35 + #36) */
const ROLE_PERMISSIONS = [
    'admin'  => ['article.create', 'article.update', 'article.delete', 'comment.moderate', 'user.manage'],
    'editor' => ['article.create', 'article.update', 'comment.moderate'],
    'reader' => [],
];

function can(?array $user, string $permission): bool
{
    if ($user === null) return false;
    return in_array($permission, ROLE_PERMISSIONS[$user['role']] ?? [], true);
}

/** Gate System (#38) — یک‌خطی */
function gate(?array $user, string $permission): bool
{
    return can($user, $permission);
}

/** Policy System (#37) — منطق مالکیت */
final class ArticlePolicy
{
    public static function update(array $user, array $article): bool
    {
        return can($user, 'article.update')
            && ($user['role'] === 'admin' || ($article['authorId'] ?? 0) === $user['id']);
    }

    public static function delete(array $user, array $article): bool
    {
        return can($user, 'article.delete')
            && ($user['role'] === 'admin' || ($article['authorId'] ?? 0) === $user['id']);
    }
}
