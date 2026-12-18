<?php

declare(strict_types=1);

/**
 * Mapper حساب‌ها — اجرای واقعی INSERT/UPDATE/SELECT/DELETE روی دیتابیس.
 * Unit of Work از همین Mapper برای اعمال تغییرات استفاده می‌کند.
 */
final class AccountMapper
{
    public function __construct(
        private readonly InMemoryDatabase $db,
    ) {
    }

    public function insert(Account $account): void
    {
        $account->assignId($this->db->insert('accounts', [
            'owner'   => $account->owner(),
            'balance' => $account->balance(),
        ]));
    }

    public function update(Account $account): void
    {
        $this->db->update('accounts', $account->id(), [
            'owner'   => $account->owner(),
            'balance' => $account->balance(),
        ]);
    }

    public function delete(Account $account): void
    {
        $this->db->delete('accounts', $account->id());
    }

    public function findById(int $id): ?Account
    {
        $row = $this->db->selectById('accounts', $id);

        return $row === null
            ? null
            : Account::reconstitute((int) $row['id'], $row['owner'], (float) $row['balance']);
    }
}
