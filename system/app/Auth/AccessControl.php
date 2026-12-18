<?php

/**
 * نقش‌ها، مجوزها و دروازه (Roles / Permissions / Gate / Policy)
 * ---------------------------------------------------------------
 * سه لایه‌ی کنترل دسترسی که با هم کار می‌کنند:
 *
 *   Role (نقش)       : «این کاربر کیست؟» — admin, editor, member
 *   Permission (مجوز): «چه کاری مجاز است؟» — post.create, post.delete
 *   Gate (دروازه)    : «این کارِ خاص روی این منبعِ خاص مجاز است؟»
 *                      با Closure که هر منطقی می‌تواند داشته باشد
 *
 * تفاوت Policy و Gate:
 *   Policy = قوانین متمرکز برای یک مدل خاص (PostPolicy)
 *   Gate   = برای چک‌های عمومی و پراکنده
 *   هر دو یک کار می‌کنند؛ انتخاب سلیقه‌ای/سازمانی است
 *
 * مثال واقعی (سایت خبری):
 *   - member فقط comment می‌گذارد
 *   - editor پستِ خودش را ویرایش/منتشر می‌کند
 *   - admin هر پستی را حذف می‌کند (edit-any)
 */

declare(strict_types=1);

namespace App\Auth;

final class AccessControl
{
    /** نقش‌ها → مجموعه‌ی مجوزها */
    private array $roles = [];

    /** دروازه‌های Closure: name => fn(User|null $user, mixed $resource): bool */
    private array $gates = [];

    /** تعریف نقش جدید با مجوزهایش */
    public function defineRole(string $role, array $permissions): void
    {
        $this->roles[$role] = array_fill_keys($permissions, true);
    }

    /** تعریف دروازه (قانون پویا با منطق دلخواه) */
    public function defineGate(string $name, callable $callback): void
    {
        $this->gates[$name] = $callback;
    }

    /** نقش‌های تعریف‌شده (برای seed/دمو) */
    public function definedRoles(): array
    {
        return array_keys($this->roles);
    }

    /**
     * آیا کاربر مجوز را دارد؟
     * admin همیشه همه‌چیز می‌تواند (super-role).
     */
    public function hasPermission(?array $user, string $permission): bool
    {
        if ($user === null) {
            return false;
        }

        $role = (string) ($user['role'] ?? '');

        // نقش admin بدون شرط دسترسی کامل دارد
        if ($role === 'admin' || in_array($permission, $this->roles[$role] ?? [], true)) {
            return true;
        }

        return false;
    }

    /**
     * بررسی Gate با منبع دلخواه.
     * $user و $resource به Closure پاس می‌شوند.
     */
    public function allows(string $gate, ?array $user, mixed $resource = null): bool
    {
        if (!isset($this->gates[$gate])) {
            return false;
        }

        return (bool) ($this->gates[$gate])($user, $resource);
    }

    /**
     * بررسی اجباری — اگر نپذیرفت AuthorizationException.
     * اسم «Policy-style» را هم همین می‌آید: فقط یک خط در کنترلر.
     */
    public function authorize(string $gate, ?array $user, mixed $resource = null): void
    {
        if (!$this->allows($gate, $user, $resource)) {
            throw new \App\Core\Exceptions\AuthorizationException();
        }
    }
}
