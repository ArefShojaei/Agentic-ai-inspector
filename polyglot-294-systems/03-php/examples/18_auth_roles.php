<?php
// مثال ۱۸: Authentication (#21) + Role (#35) + Permission (#36) + Gate (#38) + Policy (#37)
// اجرا: php examples/18_auth_roles.php

// طبق فایل زمینه:
//   Authentication = «تو چه کسی هستی؟»    Authorization = «اجازه‌ی چه کاری داری؟»

final class AuthService
{
    private array $users = [];
    private array $sessions = [];

    public function register(string $name, string $email, string $password, string $role = 'reader'): array
    {
        if (isset($this->users[$email])) throw new RuntimeException("ایمیل تکراری است");
        $this->users[$email] = [
            'id' => count($this->users) + 1,
            'name' => $name, 'email' => $email, 'role' => $role,
            'hash' => password_hash($password, PASSWORD_DEFAULT),   // هش امن (bcrypt)
        ];
        unset($this->users[$email]['salt']);
        return $this->public($this->users[$email]);
    }

    public function login(string $email, string $password): array
    {
        $u = $this->users[$email] ?? null;
        if (!$u || !password_verify($password, $u['hash'])) {
            throw new RuntimeException("ایمیل یا رمز اشتباه است", 401);
        }
        $token = bin2hex(random_bytes(16));
        $this->sessions[$token] = $u['id'];
        return ['token' => $token, 'user' => $this->public($u)];
    }

    public function check(?string $token): ?array
    {
        if (!$token || !isset($this->sessions[$token])) return null;
        foreach ($this->users as $u) {
            if ($u['id'] === $this->sessions[$token]) return $this->public($u);
        }
        return null;
    }

    private function public(array $u): array { unset($u['hash']); return $u; }
}

// ---------------- Role + Permission + Gate ----------------
const ROLE_PERMISSIONS = [
    'admin'  => ['article.create', 'article.update', 'article.delete', 'user.manage'],
    'editor' => ['article.create', 'article.update'],
    'reader' => [],
];

function can(array $user, string $permission): bool
{
    return in_array($permission, ROLE_PERMISSIONS[$user['role']] ?? [], true);
}

// Gate System (#38) — یک‌خطی:
function gate(array $user, string $permission): bool { return can($user, $permission); }

// Policy System (#37) — منطق مالکیت:
final class ArticlePolicy
{
    public static function update(array $user, array $article): bool
    {
        return can($user, 'article.update')
            && ($user['role'] === 'admin' || $article['authorId'] === $user['id']);
    }
    public static function delete(array $user, array $article): bool
    {
        return $user['role'] === 'admin';
    }
}

// ---------------- سناریو ----------------
$auth = new AuthService();
$auth->register('سارا', 'sara@x.co', 'secret123', 'editor');
$auth->register('علی', 'ali@x.co', 'admin123', 'admin');

$login = $auth->login('sara@x.co', 'secret123');
$user = $login['user'];
echo "کاربر از توکن: ", $auth->check($login['token'])['name'], "\n";

echo "editor article.create؟ ", gate($user, 'article.create') ? 'yes' : 'no', "\n";
echo "editor user.manage؟ ",    gate($user, 'user.manage') ? 'yes' : 'no', "\n";

$article = ['id' => 1, 'authorId' => $user['id'], 'title' => 'PHP!'];
echo "Policy ویرایش خودش: ", ArticlePolicy::update($user, $article) ? 'yes' : 'no', "\n";

$other = ['id' => 2, 'authorId' => 99, 'title' => 'دیگری'];
echo "Policy ویرایش دیگران: ", ArticlePolicy::update($user, $other) ? 'yes' : 'no', "\n";

$admin = $auth->login('ali@x.co', 'admin123')['user'];
echo "Policy حذف توسط admin: ", ArticlePolicy::delete($admin, $article) ? 'yes' : 'no', "\n";
echo "Policy حذف توسط editor: ", ArticlePolicy::delete($user, $article) ? 'yes' : 'no', "\n";

try { $auth->login('sara@x.co', 'wrong'); }
catch (RuntimeException $e) { echo "ورود ناموفق: ", $e->getMessage(), "\n"; }
