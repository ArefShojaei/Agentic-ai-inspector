<?php

declare(strict_types=1);

namespace Mini\Queue;

/**
 * Queue System (#169) + Job (#170) + Worker (#171) + Retry (#174) + Failed (#175) + Priority (#176)
 * طبق فایل زمینه: کارِ سنگین (ایمیل) نباید درخواست کاربر را معطل کند.
 */
final class Queue
{
    /** @var array<int, array{name: string, handler: callable, payload: array, attempts: int, priority: int}> */
    private array $jobs = [];
    /** @var array<int, array> */
    private array $failed = [];
    private bool $processing = false;
    public array $stats = ['processed' => 0, 'failed' => 0];

    public function __construct(private readonly int $maxAttempts = 3) {}

    public function push(string $name, callable $handler, array $payload = [], int $priority = 0): void
    {
        $this->jobs[] = [
            'name' => $name, 'handler' => $handler,
            'payload' => $payload, 'attempts' => 0, 'priority' => $priority,
        ];
        usort($this->jobs, fn (array $a, array $b): int => $b['priority'] <=> $a['priority']);
        $this->drain();
    }

    private function drain(): void
    {
        if ($this->processing) return;
        $this->processing = true;
        try {
            while ($job = array_shift($this->jobs)) {
                try {
                    ($job['handler'])($job['payload']);
                    $this->stats['processed']++;
                } catch (\Throwable $e) {
                    $job['attempts']++;
                    if ($job['attempts'] < $this->maxAttempts) {
                        usleep(20000 * $job['attempts']);       // backoff کوچک
                        $this->jobs[] = $job;
                        usort($this->jobs, fn (array $a, array $b): int => $b['priority'] <=> $a['priority']);
                    } else {
                        $job['error'] = $e->getMessage();
                        $this->failed[] = $job;
                        $this->stats['failed']++;
                    }
                }
            }
        } finally {
            $this->processing = false;
        }
    }

    public function flush(): void
    {
        while ($this->processing || $this->jobs !== []) {
            usleep(10000);
        }
    }

    public function failedJobs(): array
    {
        return $this->failed;
    }
}
