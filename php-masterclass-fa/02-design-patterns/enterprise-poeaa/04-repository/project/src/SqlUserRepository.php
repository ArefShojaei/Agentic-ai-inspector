<?php

declare(strict_types=1);

/**
 * پیاده‌سازی «SQL» همین Repository.
 * این‌جا نشان می‌دهیم سوییچ از حافظه به دیتابیس، فقط تعویض کلاس است؛
 * Interface و همه‌ی کدهای فراخوان دست‌نخورده می‌مانند.
 * (در این آموزش، اجرای واقعی روی InMemoryDatabase انجام می‌شود اما
 * کوئری SQL معادل ساخته و لاگ می‌شود تا ببینید در دنیای واقعی چه اجرا می‌شود.)
 */
final class SqlUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private readonly InMemoryDatabase $db,
    ) {
    }

    public function save(User $user): void
    {
        if ($user->id() === null) {
            $user->assignId($this->db->insert('users', [
                'name'     => $user->name(),
                'email'    => $user->email(),
                'is_admin' => $user->isAdmin(),
            ]));

            return;
        }

        $this->db->update('users', $user->id(), [
            'name'     => $user->name(),
            'email'    => $user->email(),
            'is_admin' => $user->isAdmin(),
        ]);
    }

    public function findById(int $id): ?User
    {
        $row = $this->db->selectById('users', $id); // SELECT ... WHERE id = ?

        return $row === null ? null : $this->hydrate($row);
    }

    public function findByEmail(string $email): ?User
    {
        foreach ($this->db->select('users') as $row) {
            if ($row['email'] === $email) {
                return $this->hydrate($row);
            }
        }

        return null;
    }

    public function findAll(): array
    {
        return array_map(
            fn (array $row): User => $this->hydrate($row),
            $this->db->select('users')
        );
    }

    public function delete(int $id): void
    {
        $this->db->delete('users', $id); // DELETE FROM users WHERE id = ?
    }

    /** تبدیل رکورد خام به موجودیت (نقش کوچک Data Mapper) */
    private function hydrate(array $row): User
    {
        return new User(
            $row['name'],
            $row['email'],
            (bool) $row['is_admin'],
            (int) $row['id'],
        );
    }
}
