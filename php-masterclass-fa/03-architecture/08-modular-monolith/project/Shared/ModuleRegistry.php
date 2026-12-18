<?php

declare(strict_types=1);

namespace Modular\Shared;

/**
 * رجیستری ماژول‌ها — قلب مونولیت ماژولار.
 *
 * سه کار می‌کند:
 *  ۱. ثبت و boot ماژول‌ها؛
 *  ۲. نگاشت «قرارداد عمومی» به پیاده‌سازی + صاحبش (contract/expose)؛
 *  ۳. باس رویدادِ بین‌ماژولی که مشترکینِ ماژولِ خاموش را اجرا نمی‌کند.
 *
 * این همان نقشی است که Service Container فریم‌ورک در نسخه‌ی واقعی بازی می‌کند.
 */
final class ModuleRegistry
{
    /** @var array<string, Module> */
    private array $modules = [];

    /** @var array<string, bool> نام ماژول => فعال/غیرفعال */
    private array $enabled = [];

    /** @var array<class-string, object> قرارداد => پیاده‌سازی */
    private array $contracts = [];

    /** @var array<class-string, string> قرارداد => ماژولِ صاحب */
    private array $contractOwners = [];

    /** @var array<string, list<array{module: string, handler: callable}>> */
    private array $subscribers = [];

    /** ماژولی که همین الان در حال boot شدن است (برای ثبت صاحبِ قرارداد/اشتراک) */
    private ?string $booting = null;

    public function register(Module $module, bool $enabled = true): void
    {
        $this->modules[$module->name()] = $module;
        $this->enabled[$module->name()] = $enabled;
    }

    /** boot همه‌ی ماژول‌ها — حتی خاموش‌ها سیم می‌شوند تا با روشن‌شدن آماده باشند */
    public function boot(): void
    {
        foreach ($this->modules as $name => $module) {
            $this->booting = $name;
            $module->boot($this);
            $this->booting = null;
        }
    }

    public function enable(string $name): void
    {
        $this->assertKnown($name);
        $this->enabled[$name] = true;
    }

    public function disable(string $name): void
    {
        $this->assertKnown($name);
        $this->enabled[$name] = false;
    }

    public function isEnabled(string $name): bool
    {
        return $this->enabled[$name] ?? false;
    }

    /** @return array<string, bool> نام ماژول => فعال/غیرفعال */
    public function status(): array
    {
        return $this->enabled;
    }

    /** هر ماژول هنگام boot، قرارداد عمومی‌اش را «عرضه» می‌کند */
    public function expose(string $contractClass, object $implementation): void
    {
        $this->contracts[$contractClass] = $implementation;
        $this->contractOwners[$contractClass] = $this->booting ?? 'app';
    }

    /**
     * گرفتن قراردادِ یک ماژول دیگر — فقط نقطه‌ی مجازِ عبور از مرز ماژول.
     * باید «موقع فراخوانی» صدا زده شود تا خاموش/روشن‌شدنِ صاحب قرارداد اثر بگذارد.
     */
    public function contract(string $contractClass): object
    {
        $owner = $this->contractOwners[$contractClass]
            ?? throw new \RuntimeException("قرارداد {$contractClass} توسط هیچ ماژولی عرضه نشده است.");
        if (!$this->isEnabled($owner)) {
            throw new ModuleDisabledException(
                "ماژول «{$owner}» (مالک {$contractClass}) غیرفعال است."
            );
        }

        return $this->contracts[$contractClass];
    }

    /** مشترک‌شدن ماژول در حال boot به یک رویداد بین‌ماژولی */
    public function subscribe(string $eventName, callable $handler): void
    {
        $this->subscribers[$eventName][] = ['module' => $this->booting ?? 'app', 'handler' => $handler];
    }

    /** انتشار رویداد بین‌ماژولی — مشترکینِ ماژولِ خاموش نادیده گرفته می‌شوند */
    public function publish(string $eventName, object $event): void
    {
        foreach ($this->subscribers[$eventName] ?? [] as $subscription) {
            if (!$this->isEnabled($subscription['module'])) {
                continue; // ماژول خاموش: نه اجرا می‌شود، نه بقیه را می‌اندازد
            }
            ($subscription['handler'])($event);
        }
    }

    private function assertKnown(string $name): void
    {
        if (!isset($this->modules[$name])) {
            throw new \RuntimeException("ماژولی با نام «{$name}» ثبت نشده است.");
        }
    }
}
