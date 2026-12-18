<?php

declare(strict_types=1);

/**
 * ViewModel در MVVM — state نمایشی + منطق نمایش (فیلتر، شمارش...).
 * برخلاف MVP هیچ متدی برای «رندر کن» ندارد؛ فقط state خود را نگه می‌دارد
 * و بعد از هر تغییر، رویداد انتشار می‌دهد. View خودش مشترک این رویداد شده
 * و خودش را به‌روز می‌کند — Presenter حذف شده است.
 */
final class TaskViewModel extends Observable
{
    public const EVENT_TASKS_CHANGED = 'tasks_changed';

    private const FILTERS = ['all', 'pending', 'done'];

    /** @var array<int, array{title: string, done: bool}> */
    private array $tasks = [];

    private int $nextId = 1;

    private string $filter = 'all';

    public function addTask(string $title): void
    {
        $this->tasks[$this->nextId++] = ['title' => $title, 'done' => false];
        $this->notify(self::EVENT_TASKS_CHANGED);
    }

    public function toggleTask(int $id): void
    {
        if (isset($this->tasks[$id])) {
            $this->tasks[$id]['done'] = !$this->tasks[$id]['done'];
            $this->notify(self::EVENT_TASKS_CHANGED);
        }
    }

    /** تغییر فیلتر نمایش (همه / باز / انجام‌شده) — منطقِ نمایش اینجاست نه در View */
    public function setFilter(string $filter): void
    {
        if (!in_array($filter, self::FILTERS, true)) {
            throw new InvalidArgumentException("فیلتر نامعتبر: {$filter}");
        }

        $this->filter = $filter;
        $this->notify(self::EVENT_TASKS_CHANGED);
    }

    /** @return list<array{title: string, done: bool}> */
    public function visibleTasks(): array
    {
        return array_values(array_filter(
            $this->tasks,
            function (array $task): bool {
                return match ($this->filter) {
                    'pending' => !$task['done'],
                    'done' => $task['done'],
                    default => true,
                };
            },
        ));
    }

    /** @return array{total: int, done: int, filter: string} */
    public function stats(): array
    {
        return [
            'total' => count($this->tasks),
            'done' => count(array_filter($this->tasks, static fn (array $t): bool => $t['done'])),
            'filter' => $this->filter,
        ];
    }
}
