<?php
// درس ۹: namespace + autoloading (PSR-4 بدون Composer)
// اجرا: php examples/09_namespaces.php

// ---- namespace شبیه‌سازی‌شده در همین فایل ----
// فایل واقعی: src/Core/Container.php با namespace App\Core;
namespace App\Demo {

    class Container
    {
        /** @var array<string, callable|object> */
        private array $bindings = [];

        public function set(string $key, callable|object $value): void
        {
            $this->bindings[$key] = $value;
        }
        public function get(string $key): mixed
        {
            $b = $this->bindings[$key] ?? throw new RuntimeException("«$key» ثبت نشده");
            return is_callable($b) ? $b($this) : $b;
        }
    }

    class Greeter
    {
        public function greet(string $name): string
        {
            return "سلام $name (از " . self::class . ")";
        }
    }
}

namespace App\Demo\App {
    // use — نام‌گذاری کوتاه‌تر:
    use App\Demo\{Container, Greeter as G};

    $c = new Container();
    $c->set("greeter", new G());
    echo $c->get("greeter")->greet("سارا"), "\n";
}

namespace {
    // autoloading — همان چیزی که Composer خودکار انجام می‌دهد:
    spl_autoload_register(function (string $class): void {
        // Mini\Auth\Token → examples/09_lib/Mini/Auth/Token.php
        $prefix = "Mini\\";
        if (str_starts_with($class, $prefix)) {
            // کل namespace به مسیر تبدیل می‌شود (prefix هم در مسیر می‌ماند):
            $path = __DIR__ . "/09_lib/" . str_replace("\\", "/", $class) . ".php";
            if (file_exists($path)) require $path;
        }
    });

    // این کلاس‌ها در فایل‌های جدا هستند:
    $repo = new Mini\Repo\UserRepository();
    echo $repo->find(1)["name"] ?? "?", "\n";
    echo Mini\Auth\Token::issue("user-1"), "\n";
}
