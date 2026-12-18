<?php

declare(strict_types=1);

/**
 * پراکسی ۳ — کنترل دسترسی (Protection Proxy)
 * انبارِ گزارش‌ها با نقش‌های admin/editor/viewer؛ پراکسیِ نگهبانِ جلوی آن.
 */

/** نقش کاربر — هر نقش مجموعه‌ای از مجوزها دارد */
enum Role: string
{
    case Admin = 'مدیر سیستم';
    case Editor = 'ویراستار';
    case Viewer = 'بازدیدکننده';
}

interface ReportRepository
{
    public function get(string $id): string;

    public function publish(string $id, string $title): string;

    public function delete(string $id): string;
}

/** شیء اصلی: انبارِ درون‌حافظه‌ایِ گزارش‌ها — هیچ چیزی از نقش‌ها نمی‌داند */
final class InMemoryReportRepository implements ReportRepository
{
    /** @var array<string, string> */
    private array $reports = ['r-101' => 'گزارش فروش شهریور'];

    public function get(string $id): string
    {
        return $this->reports[$id] ?? 'گزارشی با شناسه‌ی «' . $id . '» پیدا نشد';
    }

    public function publish(string $id, string $title): string
    {
        $this->reports[$id] = $title;

        return "انبار: گزارش «{$title}» با شناسه‌ی {$id} ثبت شد";
    }

    public function delete(string $id): string
    {
        unset($this->reports[$id]);

        return "انبار: گزارش {$id} حذف شد";
    }
}

/** جانشینِ نگهبان: همان اینترفیسِ انبار، ولی درِ هر متد را با نقشِ کاربر می‌سنجد */
final class AccessProxy implements ReportRepository
{
    public function __construct(
        private readonly ReportRepository $inner,
        private readonly Role $role,
    ) {
    }

    public function get(string $id): string
    {
        // خواندن برای همه مجاز است — مستقیم عبور
        return $this->inner->get($id);
    }

    public function publish(string $id, string $title): string
    {
        return match ($this->role) {
            Role::Admin, Role::Editor => $this->inner->publish($id, $title),
            Role::Viewer => $this->deny('انتشار', $this->role),
        };
    }

    public function delete(string $id): string
    {
        return match ($this->role) {
            Role::Admin => $this->inner->delete($id),
            Role::Viewer, Role::Editor => $this->deny('حذف', $this->role),
        };
    }

    private function deny(string $action, Role $role): string
    {
        return "⛔ پراکسیِ دسترسی: «{$role->value}» اجازه‌ی {$action} گزارش را ندارد";
    }
}
