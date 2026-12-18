<?php

declare(strict_types=1);

/**
 * Unit of Work — دفتر کلِ تغییرات.
 * اشیاء را در وضعیت‌های new/dirty/deleted ثبت می‌کند و همه را در یک تراکنش اعمال می‌کند.
 * تا commit نشود، هیچ کوئری نوشتنی اجرا نمی‌شود.
 */
final class UnitOfWork
{
    private const STATE_NEW     = 'new';
    private const STATE_DIRTY   = 'dirty';
    private const STATE_DELETED = 'deleted';

    /** @var array<string, array<int, Account>> اشیاء ثبت‌شده به تفکیک وضعیت */
    private array $tracked = [
        self::STATE_NEW     => [],
        self::STATE_DIRTY   => [],
        self::STATE_DELETED => [],
    ];

    public function __construct(
        private readonly InMemoryDatabase $db,
        private readonly AccountMapper $mapper,
    ) {
    }

    /** ثبت شیءِ تازه‌ساخته‌شده — در commit درج می‌شود */
    public function registerNew(Account $account): void
    {
        $this->assertPersistent($account, self::STATE_NEW);
        $this->tracked[self::STATE_NEW][$account->id() ?? spl_object_id($account)] = $account;
    }

    /** ثبت شیءِ تغییریافته — در commit به‌روزرسانی می‌شود */
    public function registerDirty(Account $account): void
    {
        $this->assertPersistent($account, self::STATE_DIRTY);
        $this->tracked[self::STATE_DIRTY][$account->id()] = $account;
    }

    /** ثبت شیءِ حذف‌شده — در commit حذف می‌شود */
    public function registerDeleted(Account $account): void
    {
        $this->assertPersistent($account, self::STATE_DELETED);
        $this->tracked[self::STATE_DELETED][$account->id()] = $account;
    }

    /** اعمال همه‌ی تغییرات در یک تراکنش؛ تعداد عملیات را برمی‌گرداند */
    public function commit(): int
    {
        $ops = 0;

        $this->db->transaction(function () use (&$ops): void {
            // ۱) حذف‌ها
            foreach ($this->tracked[self::STATE_DELETED] as $account) {
                $this->mapper->delete($account);
                $ops++;
            }
            // ۲) درج‌ها
            foreach ($this->tracked[self::STATE_NEW] as $account) {
                $this->mapper->insert($account);
                $ops++;
            }
            // ۳) به‌روزرسانی‌ها
            foreach ($this->tracked[self::STATE_DIRTY] as $account) {
                $this->mapper->update($account);
                $ops++;
            }
        });

        $this->clear();

        return $ops;
    }

    /** دور انداختن همه‌ی تغییرات ثبت‌نشده — هیچ کوئری‌ای اجرا نمی‌شود */
    public function rollback(): int
    {
        $discarded = $this->pendingCount();
        $this->clear();

        return $discarded;
    }

    /** چند تغییر ثبت‌شده در انتظار اعمال است؟ */
    public function pendingCount(): int
    {
        return array_sum(array_map('count', $this->tracked));
    }

    private function clear(): void
    {
        $this->tracked = [
            self::STATE_NEW     => [],
            self::STATE_DIRTY   => [],
            self::STATE_DELETED => [],
        ];
    }

    /** شیء باید شناسه‌ی پایدار داشته باشد مگر در وضعیت new */
    private function assertPersistent(Account $account, string $state): void
    {
        if ($state !== self::STATE_NEW && $account->id() === null) {
            throw new RuntimeException('شیءِ تغییر-یافته/حذف‌شده باید قبلاً ذخیره شده باشد.');
        }
    }
}
