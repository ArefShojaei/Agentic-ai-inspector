<?php
// مثال ۱۴: Service Container (#7) + Dependency Injection (#8)
// اجرا: php examples/14_container.php
//
// فایل زمینه:
//   $container->bind(UserRepository::class, MySQLUserRepository::class);
//   $container->bind(UserRepository::class, fn() => new InMemoryRepo());

// ---------------- قرارداد و پیاده‌سازی‌ها ----------------
interface UserRepository
{
    public function find(int $id): ?array;
}

final class InMemoryUserRepository implements UserRepository
{
    private array $users = [1 => ['id' => 1, 'name' => 'سارا'], 2 => ['id' => 2, 'name' => 'علی']];
    public function find(int $id): ?array { return $this->users[$id] ?? null; }
}

final class UserService
{
    public function __construct(private UserRepository $repo) {}   // ← DI از constructor
    public function getUser(int $id): array
    {
        $u = $this->repo->find($id);
        if ($u === null) throw new RuntimeException("کاربر یافت نشد");
        return $u;
    }
}

// ---------------- Container ----------------
final class Container
{
    /** @var array<string, array{factory: callable, shared: bool}> */
    private array $bindings = [];
    private array $singletons = [];

    /** ساخت نمونه با Reflection — وابستگی‌های constructor خودکار resolve می‌شوند (auto-wiring) */
    private function instantiate(string $class): object
    {
        $ref = new ReflectionClass($class);
        $ctor = $ref->getConstructor();
        if ($ctor === null) return new $class();

        $args = [];
        foreach ($ctor->getParameters() as $param) {
            $type = $param->getType();
            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $args[] = $this->resolve($type->getName());     // ← تزریق خودکار!
            } elseif ($param->isDefaultValueAvailable()) {
                $args[] = $param->getDefaultValue();
            } else {
                throw new RuntimeException("نمی‌توان «{$param->getName()}» را برای {$class} حل کرد");
            }
        }
        return $ref->newInstanceArgs($args);
    }

    public function bind(string $abstract, string|callable $concrete): void
    {
        // string → کلاس (با auto-wiring)؛ callable → factory
        $this->bindings[$abstract] = [
            'factory' => is_string($concrete)
                ? fn () => $this->instantiate($concrete)
                : $concrete,
            'shared' => false,
        ];
    }

    public function singleton(string $abstract, string|callable $concrete): void
    {
        $this->bindings[$abstract] = [
            'factory' => is_string($concrete)
                ? fn () => $this->instantiate($concrete)
                : $concrete,
            'shared' => true,
        ];
    }

    public function instance(string $abstract, object $object): void
    {
        $this->singletons[$abstract] = $object;
    }

    public function resolve(string $abstract): object
    {
        if (isset($this->singletons[$abstract])) return $this->singletons[$abstract];
        if (!isset($this->bindings[$abstract])) {
            throw new RuntimeException("[Container] «{$abstract}» ثبت نشده است");
        }
        $obj = ($this->bindings[$abstract]['factory'])($this);   // ← تزریق خودکار container
        if ($this->bindings[$abstract]['shared']) {
            $this->singletons[$abstract] = $obj;
        }
        return $obj;
    }
}

// ---------------- استفاده — سبک فایل زمینه ----------------
$container = new Container();

// bind با closure:
$container->bind(UserRepository::class, fn (Container $c) => new InMemoryUserRepository());

// singleton با کلاس (سرویس وابسته از container حل می‌شود!):
$container->singleton(UserService::class, UserService::class);

$svc = $container->resolve(UserService::class);
$svc2 = $container->resolve(UserService::class);
echo "singleton؟ ", ($svc === $svc2 ? 'بله' : 'نه'), "\n";

print_r($svc->getUser(1));

// تعویض پیاده‌سازی فقط با تغییر binding (کد سرویس دست‌نخورده):
$container->bind(UserRepository::class, fn () => new class implements UserRepository {
    public function find(int $id): ?array { return ['id' => $id, 'name' => 'فیک-کاربر']; }
});
$svcFresh = new UserService($container->resolve(UserRepository::class));
print_r($svcFresh->getUser(99));
