<?php

declare(strict_types=1);

/**
 * UserMapper با نقشه‌ی هویت اختیاری.
 * بدون نقشه: هر findById یک شیء جدید می‌سازد (کوئری + نمونه‌ی تکراری).
 * با نقشه: شناسه‌ی تکراری همان نمونه‌ی قبلی را برمی‌گرداند (بدون کوئری).
 */
final class UserMapper
{
    public function __construct(
        private readonly InMemoryDatabase $db,
        private readonly ?IdentityMap $identityMap = null,
    ) {
    }

    public function findById(int $id): ?User
    {
        // ۱) اول نقشه‌ی هویت را چک می‌کنیم — بدون هیچ کوئری
        if ($this->identityMap?->contains(User::class, $id)) {
            $this->db->log("-- IdentityMap HIT: کاربر {$id} بدون کوئری برگشت");
            /** @var User */
            return $this->identityMap->get(User::class, $id);
        }

        // ۲) کوئری واقعی
        $row = $this->db->selectById('users', $id);
        if ($row === null) {
            return null;
        }

        $user = User::reconstitute(
            (int) $row['id'],
            $row['name'],
            $row['email'],
            (bool) $row['is_admin'],
        );

        // ۳) ثبت در نقشه برای دفعات بعد
        $this->identityMap?->put(User::class, $id, $user);

        return $user;
    }

    public function insert(string $name, string $email, bool $isAdmin = false): int
    {
        return $this->db->insert('users', [
            'name'     => $name,
            'email'    => $email,
            'is_admin' => $isAdmin,
        ]);
    }
}
