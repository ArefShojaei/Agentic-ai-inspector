<?php

declare(strict_types=1);

/**
 * View در MVVM — «مقید» (Bound) به ViewModel.
 * در سازنده مشترکِ رویداد تغییر state می‌شود؛ از آن به بعد هر تغییری
 * در ViewModel باعث رندر مجدد خودِ View می‌شود — بدون اینکه کسی
 * متد رندر را صریحاً صدا بزند. این همان حسی است که Data Binding می‌دهد.
 */
final class BoundTextView
{
    private const FILTER_LABELS = [
        'all' => 'همه',
        'pending' => 'باز',
        'done' => 'انجام‌شده',
    ];

    public function __construct(
        private readonly TaskViewModel $viewModel,
    ) {
        // اتصال (binding): از این لحظه View خودش را به‌روز نگه می‌دارد
        $viewModel->subscribe(TaskViewModel::EVENT_TASKS_CHANGED, $this->render(...));
    }

    public function render(): void
    {
        $stats = $this->viewModel->stats();
        $filter = self::FILTER_LABELS[$stats['filter']];

        echo "📋 تسک‌های من — فیلتر: {$filter} (مجموع {$stats['total']}، انجام‌شده {$stats['done']})" . PHP_EOL;

        foreach ($this->viewModel->visibleTasks() as $task) {
            $check = $task['done'] ? '[✓]' : '[ ]';
            echo "   {$check} {$task['title']}" . PHP_EOL;
        }

        echo PHP_EOL;
    }
}
