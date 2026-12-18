<?php

/**
 * کانتینر تزریق وابستگی (Service Container / DI)
 * -------------------------------------------------
 * قلب معماری برنامه. وظیفه‌اش: «ساخت اشیا + تزریق وابستگی‌هایشان».
 *
 * چرا کانتینر؟
 *   فرض کن سرویس Mail به Logger نیاز دارد و Logger به Config نیاز دارد.
 *   بدون کانتینر باید زنجیره‌ی new را دستی بنویسی و با هر تغییر،
 *   ده‌ها فایل را اصلاح کنی (این همان "Constructor Hell" است).
 *
 * کانتینر با Reflection می‌سیند سازنده‌ی هر کلاس را می‌خواند،
 * نوع هر آرگومان را پیدا می‌کند و همان را (به‌صورت بازگشتی) می‌سازد.
 *
 * سیکل زندگی:
 *   bind()     → هر بار get() یک نمونه‌ی جدید می‌سازد
 *   singleton() → فقط بار اول می‌سازد و همان را نگه می‌دارد
 *
 * نکته‌ی SOLID:
 *   DIP ( Dependency Inversion ) — کلاس‌ها به interface تکیه می‌کنند،
 *   نه به کلاس مشخص؛ کانتینر در لحظه‌ی get مشخص می‌کند کدام پیاده‌سازی ساخته شود.
 */

declare(strict_types=1);

namespace App\Core;

use App\Core\Contracts\ContainerInterface;
use Closure;
use ReflectionClass;
use ReflectionFunction;
use ReflectionNamedType;
use RuntimeException;

final class Container implements ContainerInterface
{
    /** آبجکت‌های ثبت‌شده: id => ['concrete' => ..., 'shared' => bool] */
    private array $bindings = [];

    /** نمونه‌های singleton که یک بار ساخته شده‌اند */
    private array $instances = [];

    /** نگاشت Interface → پیاده‌سازی (bind تلخ خواهیم داشت) */
    private array $contextual = [];

    public function bind(string $id, Closure|string $concrete): void
    {
        $this->bindings[$id] = ['concrete' => $concrete, 'shared' => false];
        unset($this->instances[$id]);
    }

    /**
     * ثبت singleton؛ اگر concrete نده شود، همان id ساخته می‌شود
     * (برای کلاس‌هایی که وابستگی‌شان خودکار resolve می‌شود).
     */
    public function singleton(string $id, Closure|string|null $concrete = null): void
    {
        $this->bindings[$id] = ['concrete' => $concrete ?? $id, 'shared' => true];
    }

    public function instance(string $id, mixed $object): void
    {
        $this->instances[$id] = $object;
    }

    /**
     * وقتی Application خودش را delegate می‌کند، closureها به‌جای Container
     * همان Application را می‌گیرند (برای دسترسی به basePath و متدهای بالا).
     */
    private ?\App\Core\Contracts\ContainerInterface $delegateTo = null;

    public function delegateTo(\App\Core\Contracts\ContainerInterface $container): void
    {
        $this->delegateTo = $container;
    }

    /**
     * اگر Interface نیاز به یک پیاده‌سازی‌ی خاص دارد، اینجا نگاشت می‌کنیم.
     * bind(UserRepository::class, SQLiteUserRepository::class)
     */
    public function when(string $interface): self
    {
        // زنجیره‌سازی ساده برای نگاشت‌های بعدی
        $this->contextual[$interface] = [];
        return $this;
    }

    public function has(string $id): bool
    {
        return isset($this->bindings[$id]) || isset($this->instances[$id]) || class_exists($id) || interface_exists($id);
    }

    /**
     * ساخت یا برگرداندن سرویس.
     * ترتیب جست‌وجو: نمونه‌ی ساخته‌شده ← binding ثبت‌شده ← کلاس قابل‌ساخت.
     */
    public function get(string $id): mixed
    {
        // ۱) اگر singleton و قبلاً ساخته شده، همان را بده
        if (isset($this->instances[$id])) {
            return $this->instances[$id];
        }

        // ۲) اگر binding داریم، بر اساس نوع بساز
        if (isset($this->bindings[$id])) {
            $binding = $this->bindings[$id];
            $object = $this->build($binding['concrete']);
            if ($binding['shared']) {
                $this->instances[$id] = $object;
            }
            return $object;
        }

        // ۳) شناسه‌ی مستقیم کلاس/اینترفیس است → بساز
        if (class_exists($id) || interface_exists($id)) {
            $object = $this->build($id);
            if (isset($this->instances[$id])) {
                return $this->instances[$id];
            }
            return $object;
        }

        throw new RuntimeException("Nothing bound for id [{$id}] in container.");
    }

    /**
     * ساخت نمونه با تزریق وابستگی‌ها از روی Reflection.
     */
    private function build(Closure|string $concrete): mixed
    {
        // Closure → نتیجه‌ی اجرای آن را برگردان، خودِ Container هم پاس می‌شود
        if ($concrete instanceof Closure) {
            return $concrete($this->delegateTo ?? $this);
        }

        $reflector = new ReflectionClass($concrete);

        if (!$reflector->isInstantiable()) {
            // شاید یک Interface باشد که نگاشت شده
            if ($reflector->isInterface() && isset($this->bindings[$concrete])) {
                return $this->get($concrete);
            }
            throw new RuntimeException("Target [{$concrete}] is not instantiable (interface or abstract without binding).");
        }

        $constructor = $reflector->getConstructor();
        if ($constructor === null) {
            return new $concrete();
        }

        // پیدا کردن مقدار هر پارامترِ سازنده بر اساس نوع (type-hint)
        $args = [];
        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                // وابستگیِ کلاسی → بازگشتی از کانتینر بگیر
                $args[] = $this->get($type->getName());
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $args[] = $parameter->getDefaultValue();
                continue;
            }

            throw new RuntimeException(
                "Cannot resolve parameter \${$parameter->getName()} of {$concrete}::__construct()"
            );
        }

        return $reflector->newInstanceArgs($args);
    }

    /**
     * اجرای یک Closure با تزریق خودکار وابستگی‌ها به آرگومان‌ها.
     */
    public function call(Closure $callback, array $parameters = []): mixed
    {
        $reflection = new ReflectionFunction($callback);
        $args = [];

        foreach ($reflection->getParameters() as $parameter) {
            $name = $parameter->getName();
            if (array_key_exists($name, $parameters)) {
                $args[] = $parameters[$name];
                continue;
            }
            $type = $parameter->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $args[] = $this->get($type->getName());
                continue;
            }
            if ($parameter->isDefaultValueAvailable()) {
                $args[] = $parameter->getDefaultValue();
                continue;
            }
            throw new RuntimeException("Cannot resolve parameter \${$name} for closure call.");
        }

        return $callback(...$args);
    }
}
