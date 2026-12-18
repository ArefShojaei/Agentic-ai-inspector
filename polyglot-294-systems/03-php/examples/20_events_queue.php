<?php
// مثال ۲۰: Event Dispatcher (#12) + Observer (#13) + Queue (#169) + Job (#170) + Retry (#174)
// اجرا: php examples/20_events_queue.php

// ---------------- Event Dispatcher ----------------
final class EventDispatcher
{
    private array $listeners = [];      // event → callable[]
    private array $wildcards = [];
    private array $audit = [];

    public function listen(string $event, callable $listener): void
    {
        $this->listeners[$event][] = $listener;
    }

    public function listenWildcard(string $pattern, callable $listener): void
    {
        $this->wildcards[$pattern][] = $listener;
    }

    public function dispatch(string $event, array $payload = []): void
    {
        $this->audit[] = [$event, date('c')];                   // Audit (#238)
        foreach ($this->listeners[$event] ?? [] as $l) $l($payload);
        foreach ($this->wildcards as $pattern => $ls) {
            if (str_ends_with($pattern, '.*') && str_starts_with($event, substr($pattern, 0, -1))) {
                foreach ($ls as $l) $l($payload);
            }
        }
    }

    public function history(): array { return $this->audit; }
}

// ---------------- Queue ----------------
final class Queue
{
    private array $jobs = [];
    private array $failed = [];
    private bool $processing = false;

    public function push(string $name, callable $handler, array $payload = []): void
    {
        $this->jobs[] = ['name' => $name, 'handler' => $handler,
                         'payload' => $payload, 'attempts' => 0];
        $this->process();
    }

    private function process(): void                 // Worker (#171)
    {
        if ($this->processing) return;
        $this->processing = true;
        while ($job = array_shift($this->jobs)) {
            try {
                ($job['handler'])($job['payload']);
                echo "  ✅ job «{$job['name']}» انجام شد\n";
            } catch (Throwable $e) {
                $job['attempts']++;
                if ($job['attempts'] < 3) {          // Retry (#174)
                    echo "  ↩️ «{$job['name']}» تلاش مجدد ({$job['attempts']}): {$e->getMessage()}\n";
                    usleep(50000);
                    $this->jobs[] = $job;
                } else {                             // Failed Job (#175)
                    echo "  💀 «{$job['name']}» شکست خورد\n";
                    $this->failed[] = $job;
                }
            }
        }
        $this->processing = false;
    }

    public function failedJobs(): array { return $this->failed; }
}

// ---------------- سناریوی فایل زمینه ----------------
// User Registration → Create Account → Dispatch Email Job → Queue → Worker → Send Email
$events = new EventDispatcher();
$queue = new Queue();

// Observerها (Notification #76):
$events->listen('user.registered', function (array $p): void {
    echo "🔔 اعلان: خوش آمد {$p['name']}\n";
});
$events->listenWildcard('user.*', function (array $p): void {
    echo "📊 آمار: فعالیت جدید ثبت شد\n";
});

// ثبت‌نام → رویداد → job ایمیل در صف:
$events->listen('user.registered', function (array $p) use ($queue): void {
    $queue->push('email.welcome', function (array $job): void {
        if (str_contains($job['email'], 'fail')) {
            throw new RuntimeException('SMTP خطا داد');
        }
        echo "  📧 ایمیل به {$job['email']} ارسال شد\n";
    }, ['email' => $p['email']]);
});

echo "۱) ثبت‌نام:\n";
$events->dispatch('user.registered', ['name' => 'مینا', 'email' => 'mina@x.co']);
echo "۲) پاسخ فوری به کاربر برگشت (او معطل نشد!)\n";

echo "۳) ثبت‌نام دوم (با ایمیل خراب — retry را ببینید):\n";
$events->dispatch('user.registered', ['name' => 'تست', 'email' => 'bad@fail.co']);

echo "\nتاریخچه رویدادها:\n";
foreach ($events->history() as [$name, $at]) echo "  • $name @$at\n";
echo "failed jobs: ", count($queue->failedJobs()), "\n";
