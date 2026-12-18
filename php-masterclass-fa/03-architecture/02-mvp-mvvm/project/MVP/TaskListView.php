<?php

declare(strict_types=1);

/**
 * View در MVP — کاملاً منفعل (Passive View).
 * هیچ تصمیمی نمی‌گیرد، هیچ منطقی ندارد، Model را نمی‌شناسد و نمی‌داند
 * داده از کجا آمده؛ فقط داده‌ی آماده‌ی Presenter را نمایش می‌دهد.
 * اگر روزی بخواهیم خروجی HTML یا JSON باشد، همین قرارداد را با پیاده‌سازی‌ای
 * دیگر عوض می‌کنیم و Presenter دست نمی‌خورد.
 */
final class TaskListView
{
    /** نمایش پیام رویداد (پیام را Presenter انتخاب کرده است) */
    public function renderMessage(string $message): string
    {
        return "🔔 {$message}" . PHP_EOL;
    }

    /**
     * نمایش فهرست تسک‌ها — داده‌ی خام به‌صورت مستقیم چاپ می‌شود.
     *
     * @param list<Task> $tasks
     */
    public function renderList(string $title, array $tasks, int $done, int $total): string
    {
        $out = "📋 {$title} (مجموع {$total}، انجام‌شده {$done})" . PHP_EOL;

        if ($tasks === []) {
            return $out . '   (هیچ تسکی نیست)' . PHP_EOL . PHP_EOL;
        }

        foreach ($tasks as $task) {
            $check = $task->done ? '[✓]' : '[ ]';
            $out .= "   {$check} {$task->id}. {$task->title}" . PHP_EOL;
        }

        return $out . PHP_EOL;
    }
}
