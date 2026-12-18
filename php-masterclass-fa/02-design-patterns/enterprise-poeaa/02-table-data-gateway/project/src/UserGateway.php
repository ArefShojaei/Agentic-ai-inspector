<?php

declare(strict_types=1);

/**
 * Table Data Gateway برای جدول users:
 * «یک شیء، تمام دسترسی‌های یک جدول».
 * متدها رکورد آرایه‌ای برمی‌گردانند (برخلاف Data Mapper که شیء دامنه برمی‌گرداند).
 */
final class UserGateway
{
    public function __construct(
        private readonly InMemoryDatabase $db,
    ) {
    }

    /** درج کاربر جدید؛ شناسه‌ی رکورد برمی‌گرداند */
    public function insert(string $name, string $email, bool $isActive = true): int
    {
        return $this->db->insert('users', [
            'name'     => $name,
            'email'    => $email,
            'is_active' => $isActive,
        ]);
    }

    /** همه‌ی رکوردها به‌صورت آرایه‌ی خام */
    public function findAll(): array
    {
        return $this->db->select('users');
    }

    /** یک رکورد با شناسه */
    public function findById(int $id): ?array
    {
        return $this->db->selectById('users', $id);
    }

    /** جست‌وجو با ایمیل */
    public function findByEmail(string $email): ?array
    {
        $this->db->log("SELECT * FROM users WHERE email = '{$email}'");
        foreach ($this->db->select('users') as $row) {
            if ($row['email'] === $email) {
                return $row;
            }
        }

        return null;
    }

    /** فقط کاربران فعال */
    public function findActive(): array
    {
        $this->db->log('SELECT * FROM users WHERE is_active = 1');
        return array_values(array_filter(
            $this->db->select('users'),
            static fn (array $r): bool => (bool) $r['is_active']
        ));
    }

    /** به‌روزرسانی رکورد با شناسه */
    public function update(int $id, array $changes): void
    {
        $this->db->update('users', $id, $changes);
    }

    /** حذف رکورد با شناسه */
    public function delete(int $id): void
    {
        $this->db->delete('users', $id);
    }
}
