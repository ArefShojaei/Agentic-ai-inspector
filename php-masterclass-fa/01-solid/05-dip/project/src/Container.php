<?php

declare(strict_types=1);

/**
 * DI Container مینیمال خودنویس (بدون پکیج):
 * - bind: نقشه‌ی «انتزاع ← پیاده‌سازی» (کلاس، Closure یا نمونه‌ی آماده)
 * - get: ساختِ خودکارِ نمونه با Reflection؛ وابستگی‌های سازنده را بازگشتی حل می‌کند
 * نمونه‌ها به‌صورت پیش‌فرض singleton هستند.
 */
final class Container
{
    /** @var array<string, object|string> */
    private array $bindings = [];

    /** @var array<string, object> نمونه‌های حل‌شده (cache) */
    private array $instances = [];

    public function bind(string $abstract, object|string $concrete): void
    {
        $this->bindings[$abstract] = $concrete;
        unset($this->instances[$abstract]);
    }

    public function get(string $abstract): object
    {
        // ۱) اگر قبلاً حل شده، همان را بده (singleton)
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        $concrete = $this->bindings[$abstract] ?? $abstract;

        // ۲) نمونه‌ی آماده
        if (is_object($concrete) && !$concrete instanceof Closure) {
            return $this->instances[$abstract] = $concrete;
        }

        // ۳) کارخانه (Closure): خودش تصمیم می‌گیرد چطور بسازد
        if ($concrete instanceof Closure) {
            return $this->instances[$abstract] = $concrete($this);
        }

        // ۴) نام کلاس: بازگشتی با Reflection بساز
        return $this->instances[$abstract] = $this->build($concrete);
    }

    private function build(string $class): object
    {
        if (!class_exists($class)) {
            throw new InvalidArgumentException("«{$class}» کلاس یا بایندِ شناخته‌شده‌ای نیست");
        }

        $reflector = new ReflectionClass($class);
        $constructor = $reflector->getConstructor();

        if ($constructor === null) {
            return new $class();
        }

        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $arguments[] = $this->get($type->getName()); // بازگشت به همان کانتینر
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
                continue;
            }

            throw new InvalidArgumentException(
                "پارامتر «\${$parameter->getName()}» در {$class} قابل حل نیست (نوعِ غیرکلاسی بدون مقدار پیش‌فرض)",
            );
        }

        return $reflector->newInstanceArgs($arguments);
    }
}
