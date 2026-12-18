<?php

declare(strict_types=1);

namespace Mini\Core;

use RuntimeException;

/**
 * Service Container (#7) + Dependency Injection (#8)
 *
 * API مطابق فایل زمینه:
 *   $container->bind(UserRepository::class, MySQLUserRepository::class);
 *   $container->singleton(UserService::class, UserService::class);
 *   $user = $container->resolve(UserService::class);
 */
final class Container
{
    /** @var array<string, array{factory: callable, shared: bool}> */
    private array $bindings = [];
    /** @var array<string, object> */
    private array $singletons = [];
    /** @var array<string, true> جلوگیری از وابستگی چرخه‌ای */
    private array $resolving = [];

    public function bind(string $abstract, string|callable $concrete): static
    {
        $this->bindings[$abstract] = [
            'factory' => $this->toFactory($concrete),
            'shared' => false,
        ];
        return $this;
    }

    public function singleton(string $abstract, string|callable $concrete): static
    {
        $this->bindings[$abstract] = [
            'factory' => $this->toFactory($concrete),
            'shared' => true,
        ];
        return $this;
    }

    public function instance(string $abstract, object $object): static
    {
        $this->singletons[$abstract] = $object;
        return $this;
    }

    public function has(string $abstract): bool
    {
        return isset($this->singletons[$abstract]) || isset($this->bindings[$abstract]);
    }

    /** ساخت نمونه با Reflection — وابستگی‌های constructor خودکار resolve می‌شوند (auto-wiring) */
    private function instantiate(string $class): object
    {
        $ref = new \ReflectionClass($class);
        if (!$ref->isInstantiable()) {
            throw new RuntimeException("کلاس {$class} قابل نمونه‌سازی نیست");
        }
        $ctor = $ref->getConstructor();
        if ($ctor === null) {
            return new $class();
        }

        $args = [];
        foreach ($ctor->getParameters() as $param) {
            $type = $param->getType();
            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin()) {
                $args[] = $this->resolve($type->getName());     // تزریق خودکار وابستگی
            } elseif ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            } else {
                throw new RuntimeException(
                    "نمی‌توان پارامتر «{$param->getName()}» را برای {$class} حل کرد"
                );
            }
        }
        return $ref->newInstanceArgs($args);
    }

    private function toFactory(string|callable $concrete): callable
    {
        if (is_string($concrete)) {
            return fn (self $c): object => $c->instantiate($concrete);
        }
        return $concrete(...);
    }

    public function resolve(string $abstract): object
    {
        if (isset($this->singletons[$abstract])) {
            return $this->singletons[$abstract];
        }
        if (!isset($this->bindings[$abstract])) {
            // auto-wiring: کلاس ثبت‌نشده هم ساخته می‌شود
            return $this->instantiate($abstract);
        }
        if (isset($this->resolving[$abstract])) {
            throw new RuntimeException("وابستگی چرخه‌ای روی «{$abstract}»");
        }
        $this->resolving[$abstract] = true;
        try {
            $object = ($this->bindings[$abstract]['factory'])($this);
        } finally {
            unset($this->resolving[$abstract]);
        }
        if ($this->bindings[$abstract]['shared']) {
            $this->singletons[$abstract] = $object;
        }
        return $object;
    }

    /** فراخوانی متد با تزریق وابستگی‌های type-hint شده */
    public function call(object $object, string $method, array $extra = []): mixed
    {
        $ref = new \ReflectionMethod($object, $method);
        $args = [];
        foreach ($ref->getParameters() as $param) {
            $type = $param->getType();
            if ($type instanceof \ReflectionNamedType && !$type->isBuiltin() && $this->has($type->getName())) {
                $args[] = $this->resolve($type->getName());
            } elseif (array_key_exists($param->getName(), $extra)) {
                $args[] = $extra[$param->getName()];
            } elseif ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            }
        }
        return $object->$method(...$args);
    }

    /** @return string[] */
    public function keys(): array
    {
        return array_values(array_unique(array_merge(
            array_keys($this->singletons),
            array_keys($this->bindings)
        )));
    }
}
