<?php

/**
 * هسته‌ی برنامه (Application)
 * -------------------------------
 * این کلاس همان چیزی است که در Laravel با App:: یا app() می‌شناسی.
 *
 * وظایف:
 *   ۱) ساخت و نگه‌داری کانتینر (همه‌ی سرویس‌ها همین‌جا ثبت می‌شوند)
 *   ۲) اجرای چرخه‌ی درخواست: Request → Middleware → Controller → Response
 *   ۳) مدیریت استثناها با Handler
 *
 * چرخه‌ی عمر یک درخواست (Lifecycle):
 *
 *   Request::capture()
 *        ↓
 *   Router::match()          → مسیر متناظر پیدا می‌شود
 *        ↓
 *   MiddlewarePipeline        → درخواست از میدل‌ویرها عبور می‌کند
 *        ↓
 *   Controller Action        → منطق اصلی اجرا می‌شود
 *        ↓
 *   Response::send()          → پاسخ به کاربر می‌رسد
 *
 * نکته‌ی الگو (Singleton + Facade):
 *   Application::getInstance() همان نمونه‌ی واحد برنامه را می‌دهد؛
 *   توابع کمکی app() و config() به همین نمونه دسترسی دارند.
 */

declare(strict_types=1);

namespace App\Core;

use App\Core\Contracts\ContainerInterface;
use App\Core\Contracts\ServiceProviderInterface;
use App\Core\Events\EventDispatcher;
use App\Core\Exceptions\AppException;
use Closure;
use RuntimeException;
use Throwable;

final class Application implements ContainerInterface
{
    private static ?Application $instance = null;

    /** کانتینر داخلی — Application خودش مثل یک کانتینر رفتار می‌کند */
    private Container $container;

    /** ثبت‌نام‌های انجام‌شده برای جلوگیری از دوباره-ثبتی */
    private array $registered = [];

    private function __construct(
        private readonly string $basePath,
    ) {
        $this->container = new Container();
        $this->container->delegateTo($this);
        $this->registerBaseBindings();
    }

    /** نمونه‌ی واحد برنامه (Singleton) */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            throw new RuntimeException('Application not created yet. Call Application::create() first.');
        }
        return self::$instance;
    }

    /** ساخت برنامه با مسیر پایه و بارگذاری تنظیمات */
    public static function create(string $basePath): self
    {
        if (self::$instance === null) {
            self::$instance = new self($basePath);
        }
        return self::$instance;
    }

    /**
     * ثبت سرویس‌های پایه — اولین چیزی که هنگام ساخت برنامه رخ می‌دهد.
     * این‌جا همان کاری انجام می‌شود که Providerهای لاراول می‌کنند.
     */
    private function registerBaseBindings(): void
    {
        $this->container->instance(self::class, $this);
        $this->container->instance(ContainerInterface::class, $this->container);

        // Env → بعد Config → بعد EventDispatcher → بعد Logger و Handler
        $env = new Env($this->basePath . '/.env');
        $this->container->instance(Env::class, $env);

        $config = new Config($this->basePath . '/config');
        $config->set('app.env', $env->get('APP_ENV', 'local'));
        $this->container->instance(Config::class, $config);
        $this->container->instance('config', $config);

        $events = new EventDispatcher();
        $this->container->instance(EventDispatcher::class, $events);
        $this->container->instance('events', $events);

        $this->container->singleton(Router::class);
        $this->container->instance('router', $this->container->get(Router::class));

        $this->container->singleton(MiddlewarePipeline::class);
    }

    /**
     * بارگذاری Service Providerها (هر ماژول سرویس‌هایش را همین‌جا معرفی می‌کند)
     * @param array<class-string<ServiceProviderInterface>> $providers
     */
    public function registerProviders(array $providers): void
    {
        foreach ($providers as $providerClass) {
            if (isset($this->registered[$providerClass])) {
                continue;
            }

            /** @var ServiceProviderInterface $provider */
            $provider = $this->container->get($providerClass);
            $provider->register();

            $this->registered[$providerClass] = $provider;
        }

        // بعد از ثبت همه، boot می‌شوند تا به سرویس‌های همدیگر دسترسی داشته باشند
        foreach ($this->registered as $provider) {
            $provider->boot();
        }
    }

    // ------------------------------------------------------------------
    // چرخه‌ی اجرای درخواست
    // ------------------------------------------------------------------

    /**
     * پردازش کامل یک درخواست و تولید پاسخ.
     * این همان متدی است که index.php واقعی وب‌سرور صدا می‌زند.
     */
    public function handle(Request $request): Response
    {
        try {
            return $this->dispatchToRouter($request);
        } catch (Throwable $e) {
            /** @var \App\Core\Exceptions\Handler $handler */
            $handler = $this->container->get(\App\Core\Exceptions\Handler::class);
            return $handler->handle($e);
        }
    }

    private function dispatchToRouter(Request $request): Response
    {
        /** @var Router $router */
        $router = $this->container->get(Router::class);

        $matched = $router->match($request->method, $request->path);

        if ($matched === null) {
            throw new \App\Core\Exceptions\NotFoundException(
                "No route matched [{$request->method} {$request->path}]."
            );
        }

        // پارامترهای مسیر را روی Request قرار بده
        $request->setRouteParams($matched['params']);

        /** @var MiddlewarePipeline $pipeline */
        $pipeline = $this->container->get(MiddlewarePipeline::class);

        return $pipeline->send(
            $request,
            $matched['route']['middleware'],
            fn(Request $req): Response => $this->invokeAction($matched['route']['action'], $req)
        );
    }

    /**
     * فراخوانی اکشن کنترلر یا Closure با تزریق وابستگی.
     * [PostController::class, 'show'] یا function (Request $r) { ... }
     */
    private function invokeAction(mixed $action, Request $request): Response
    {
        if ($action instanceof Closure) {
            $result = $this->container->call($action, ['request' => $request]);
        } elseif (is_array($action) && count($action) === 2) {
            [$class, $method] = $action;
            $controller = $this->container->get($class);

            if (!method_exists($controller, $method)) {
                throw new RuntimeException("Method [{$method}] not found on [{$class}].");
            }

            // تزریق وابستگی‌های متد کنترلر (نکته: Request هم خودکار تزریق می‌شود)
            $result = $this->container->call(
                Closure::fromCallable([$controller, $method]),
                ['request' => $request]
            );
        } else {
            throw new RuntimeException('Invalid route action definition.');
        }

        // اگر اکشن مستقیم Response برنگردانده، آن را Response فرض کن
        if (!$result instanceof Response) {
            return Response::json($result ?? []);
        }

        return $result;
    }

    // ------------------------------------------------------------------
    // پیاده‌سازی ContainerInterface — Application خودش یک Facade روی کانتینر است
    // ------------------------------------------------------------------

    public function bind(string $id, Closure|string $concrete): void
    {
        $this->container->bind($id, $concrete);
    }

    public function singleton(string $id, Closure|string|null $concrete = null): void
    {
        $this->container->singleton($id, $concrete);
    }

    public function alias(string $alias, string $id): void
    {
        $this->container->instance($alias, $this->container->get($id));
    }

    public function instance(string $id, mixed $object): void
    {
        $this->container->instance($id, $object);
    }

    public function has(string $id): bool
    {
        return $this->container->has($id);
    }

    public function get(string $id): mixed
    {
        return $this->container->get($id);
    }

    public function call(Closure $callback, array $parameters = []): mixed
    {
        return $this->container->call($callback, $parameters);
    }

    public function basePath(string $path = ''): string
    {
        return $path === '' ? $this->basePath : $this->basePath . '/' . ltrim($path, '/');
    }
}
