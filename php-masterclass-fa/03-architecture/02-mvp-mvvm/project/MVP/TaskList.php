<?php

declare(strict_types=1);

/**
 * Model در MVP — داده و قواعد آن: افزودن، تغییر وضعیت، حذف.
 * مثل هر Model درستی، از وجود View و Presenter بی‌خبر است.
 */
final class TaskList
{
    /** @var array<int, Task> */
    private array $tasks = [];

    private int $nextId = 1;

    public function add(string $title): Task
    {
        $task = new Task($this->nextId++, $title);
        $this->tasks[$task->id] = $task;

        return $task;
    }

    public function toggle(int $id): Task
    {
        $task = $this->get($id);
        $task->done = !$task->done;

        return $task;
    }

    public function remove(int $id): void
    {
        unset($this->tasks[$id]);
    }

    /** @return list<Task> */
    public function all(): array
    {
        return array_values($this->tasks);
    }

    public function get(int $id): Task
    {
        return $this->tasks[$id]
            ?? throw new RuntimeException("تسک شماره {$id} پیدا نشد.");
    }

    public function count(): int
    {
        return count($this->tasks);
    }

    public function doneCount(): int
    {
        return count(array_filter($this->tasks, static fn (Task $t): bool => $t->done));
    }
}
