<?php

declare(strict_types=1);

namespace Cores\Architecture;

use Closure;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use RuntimeException;

/**
 * Container — قلب معماری؛ همان Service Container لاراول در ۱۲۰ خط.
 *
 * سه کاربرد:
 *   1) bind:   «هر وقت خواستی X را بساز»
 *   2) singleton: فقط یک نمونه در طول request
 *   3) make:   وابستگی‌ها را بازگشتی با Reflection تزریق می‌کند
 */
final class Container
{
    /** @var array<string, array{concrete: Closure|string, shared: bool}> */
    private array $bindings = [];

    /** @var array<string, object> نمونه‌های singleton زنده */
    private array $instances = [];

    public function bind(string $abstract, Closure|string $concrete, bool $shared = false): void
    {
        $this->bindings[$abstract] = ['concrete' => $concrete, 'shared' => $shared];
    }

    public function singleton(string $abstract, Closure|string $concrete): void
    {
        $this->bind($abstract, $concrete, shared: true);
    }

    /** قرار دادن یک نمونهٔ از پیش‌ساخته (bind instance) */
    public function instance(string $abstract, object $object): object
    {
        return $this->instances[$abstract] = $object;
    }

    public function make(string $abstract): mixed
    {
        // singleton زنده؟ همان برگرد
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        $binding = $this->bindings[$abstract] ?? null;
        $concrete = $binding['concrete'] ?? $abstract;

        $object = $concrete instanceof Closure
            ? $concrete($this)                       // قرارداد Closure
            : $this->build($concrete);               // ساخت با تزریق وابستگی

        if ($binding['shared'] ?? false) {
            $this->instances[$abstract] = $object;   // ذخیره برای کل request
        }

        return $object;
    }

    /** ساخت کلاس + تزریق خودکار وابستگی‌های سازنده (auto-wiring) */
    private function build(string $class): object
    {
        if (!class_exists($class)) {
            throw new RuntimeException("کلید/کلاس «{$class}» در Container ثبت نشده است");
        }

        $constructor = (new ReflectionClass($class))->getConstructor();

        if ($constructor === null) {
            return new $class();
        }

        // هر پارامتر سازنده را به نوبت حل می‌کنیم
        $arguments = array_map(
            fn (ReflectionParameter $param) => $this->resolveParameter($param),
            $constructor->getParameters(),
        );

        return new $class(...$arguments);
    }

    private function resolveParameter(ReflectionParameter $param): mixed
    {
        $type = $param->getType();

        // پارامتر تایپ‌دارِ کلاسی؟ → همان را هم از Container بگیر (بازگشتی)
        if ($type instanceof ReflectionNamedType && !$type->isBuiltin() && class_exists($type->getName())) {
            return $this->make($type->getName());
        }

        if ($param->isDefaultValueAvailable()) {
            return $param->getDefaultValue();       // مقدار پیش‌فرض سازنده
        }

        // پارامتر اسکالر بدون مقدار → خطای صریح، نه null خاموش
        throw new RuntimeException(
            "پارامتر \${$param->getName()} قابل تزریق نیست (تایپ اسکالر/بدون پیش‌فرض)"
        );
    }

    /** نمونهٔ (نمونهٔ قابل حمل) برای make در جاهای دیگر */
    public function has(string $abstract): bool
    {
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract])
            || class_exists($abstract);
    }
}
