<?php

declare(strict_types=1);

/**
 * Presenter در MVP — میانجی واقعی.
 * ورودی کاربر را می‌گیرد، Model را تغییر می‌دهد و بعد «صریحاً»
 * متدهای View را با داده‌ی آماده صدا می‌زند.
 * View منفعل است؛ هیچ‌وقت خودش از Model نمی‌پرسد «چه شده؟».
 */
final class TaskListPresenter
{
    public function __construct(
        private readonly TaskList $model,
        private readonly TaskListView $view,
    ) {
    }

    public function addTask(string $title): void
    {
        $task = $this->model->add($title);
        $this->renderCurrentState("تسک «{$task->title}» اضافه شد.");
    }

    public function toggleTask(int $id): void
    {
        $task = $this->model->toggle($id);
        $state = $task->done ? 'انجام‌شده' : 'باز';
        $this->renderCurrentState("«{$task->title}» اکنون {$state} است.");
    }

    public function removeTask(int $id): void
    {
        $title = $this->model->get($id)->title;
        $this->model->remove($id);
        $this->renderCurrentState("تسک «{$title}» حذف شد.");
    }

    /**
     * قلب الگو: به‌روزرسانی صریح View توسط Presenter.
     * Presenter داده‌ی خام Model را به داده‌ی نمایشی تبدیل می‌کند و پاس می‌دهد.
     */
    private function renderCurrentState(string $message): void
    {
        echo $this->view->renderMessage($message);
        echo $this->view->renderList(
            'تسک‌های من',
            $this->model->all(),
            $this->model->doneCount(),
            $this->model->count(),
        );
    }
}
