<?php

declare(strict_types=1);

/**
 * دموی مینیمال Unit of Work — همه‌چیز در یک فایل.
 * «دفتری» که تغییرات اشیاء را ثبت می‌کند و در پایان همه را یکجا اعمال می‌کند.
 */

/** موجودیت ساده‌ی رکورد کارمند */
final class Employee
{
    public function __construct(
        public readonly string $name,
        public float $salary,
        public ?int $id = null,
    ) {
    }
}

/** دفتر تغییرات (Unit of Work) */
final class EmployeeUnitOfWork
{
    /** @var array<int, callable> لیست عملیات معوق */
    private array $pending = [];

    public function scheduleUpdate(Employee $employee, callable $applyUpdate): void
    {
        $this->pending[] = $applyUpdate; // فقط ثبت؛ اجرا در commit
    }

    /** اعمال همه‌ی عملیات معوق و برگرداندن تعدادشان */
    public function commit(): int
    {
        $count = count($this->pending);
        foreach ($this->pending as $apply) {
            $apply();
        }
        $this->pending = [];

        return $count;
    }

    public function pending(): int
    {
        return count($this->pending);
    }
}

// ----- اجرای دمو -----
/** جدول آرایه‌ای: شناسه → حقوق */
$database = [1 => 5000.0, 2 => 7000.0];

$alice = new Employee('آلیس', 5000.0, id: 1);
$bob   = new Employee('باب', 7000.0, id: 2);

$uow = new EmployeeUnitOfWork();
$uow->scheduleUpdate($alice, static function () use ($alice, &$database): void {
    $database[$alice->id] = $alice->salary; // UPDATE معوق
});
$uow->scheduleUpdate($bob, static function () use ($bob, &$database): void {
    $database[$bob->id] = $bob->salary;
});

echo "تغییرات در انتظار: {$uow->pending()}\n";
$alice->salary = 5500.0;
$bob->salary = 7300.0;

$applied = $uow->commit();
echo "اعمال‌شده در یک commit: {$applied} رکورد\n";
echo "دیتابیس: آلیس={$database[1]} ، باب={$database[2]}\n";
