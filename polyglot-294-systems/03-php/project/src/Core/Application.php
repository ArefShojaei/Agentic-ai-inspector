<?php

declare(strict_types=1);

namespace Mini\Core;

use Mini\Config\Config;
use Mini\Events\Dispatcher;
use Mini\Http\{Context, Request, Response};
use Mini\Middleware\Pipeline;
use Mini\Routing\Router;
use Mini\Core\{AppError, ValidationError};

/**
 * Application Core — چسب‌دهنده‌ی همه‌ی سیستم‌ها
 * Lifecycle (#14) + Exception Handler (#15) + Error Handler (#16) + Service Provider (#18)
 *
 * هدف فایل زمینه: «هسته‌ای شبیه Laravel، اما ساده‌تر و قابل‌درک‌تر» — همین کلاس است.
 */
final class Application
{
    public readonly Container $container;
    public readonly Config $config;
    public readonly Dispatcher $events;
    public readonly Router $router;
    public readonly \Mini\Auth\AuthService $auth;
    private readonly Pipeline $pipeline;
    /** @var array<int, array{level: string, message: string, at: string}> */
    private array $logs = [];
    private bool $booted = false;

    public function __construct(public readonly string $baseDir)
    {
        $this->container = new Container();
        $this->config = new Config();
        $this->events = new Dispatcher();
        $this->router = new Router();
        $this->auth = new \Mini\Auth\AuthService();
        $this->pipeline = new Pipeline();

        // ثبت خودِ هسته:
        $this->container->instance(self::class, $this);
        $this->container->instance(Config::class, $this->config);
        $this->container->instance(Dispatcher::class, $this->events);
        $this->container->instance(Router::class, $this->router);
        $this->container->instance(\Mini\Auth\AuthService::class, $this->auth);
        $this->container->singleton(\Mini\Queue\Queue::class, \Mini\Queue\Queue::class);

        // Repositoryها — singleton تا همه یک مخزن مشترک ببینند (#128)
        $this->container->singleton(
            \Mini\Repository\Repository::class . ':articles',
            fn (): \Mini\Repository\InMemoryRepository => new \Mini\Repository\InMemoryRepository()
        );
    }

    public function bootstrap(): static
    {
        if ($this->booted) return $this;
        $this->config->bootstrap($this->baseDir);
        $this->booted = true;
        return $this;
    }

    public function use(callable $mw): static
    {
        $this->pipeline->use($mw);
        return $this;
    }

    public function get(string $p, callable|array $h): static    { $this->router->get($p, $h); return $this; }
    public function post(string $p, callable|array $h): static   { $this->router->post($p, $h); return $this; }
    public function put(string $p, callable|array $h): static    { $this->router->put($p, $h); return $this; }
    public function patch(string $p, callable|array $h): static  { $this->router->patch($p, $h); return $this; }
    public function delete(string $p, callable|array $h): static { $this->router->delete($p, $h); return $this; }

    public function log(string $level, string $message): void
    {
        $this->logs[] = ['level' => $level, 'message' => $message, 'at' => date('c')];
    }

    /** @return array<int, array{level: string, message: string, at: string}> */
    public function logs(): array
    {
        return $this->logs;
    }

    /** پردازش یک درخواست — تمام چرخه (#14) */
    public function handle(Request $request): array
    {
        $response = Response::make();
        $ctx = new Context($request, $response, $this);

        try {
            $match = $this->router->match($request->method, $request->path);
            if ($match === null) {
                throw new RouteNotFoundError($request->method, $request->path);
            }
            $request->params = $match['params'];
            $result = $this->pipeline->handle($ctx, function (Context $ctx) use ($match): mixed {
                return $this->invoke($match['handler'], $ctx);
            });
            if (is_array($result) && isset($result['status'], $result['headers'])) {
                return $result;                        // handler خودش Response ساخت
            }
            return $response->json($result);
        } catch (\Throwable $e) {
            return $this->renderError($e);
        }
    }

    /** اجرای handler — closure یا [Controller::class, 'method'] (سبک فایل زمینه) */
    private function invoke(callable|array $handler, Context $ctx): mixed
    {
        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            $controller = $this->container->resolve($class);
            return $this->container->call($controller, $method, ['ctx' => $ctx]);
        }
        return $handler($ctx);
    }

    /** Exception Handler (#15) — تبدیل خطا به پاسخ JSON */
    private function renderError(\Throwable $e): array
    {
        $status = $e instanceof AppError ? $e->status : 500;
        $this->log('error', "{$status}: {$e->getMessage()}");

        $body = ['error' => $e->getMessage() !== '' ? $e->getMessage() : 'خطای داخلی سرور'];
        if ($e instanceof ValidationError) {
            $body['errors'] = $e->errors;
        }
        if ($this->config->get('app.debug', true) && $status >= 500) {
            $body['stack'] = array_slice(explode("\n", (string) $e->getTraceAsString()), 0, 3);
        }
        return Response::make()->status($status)->json($body);
    }

    /** helper دمو — مثل fetch */
    public function send(string $method, string $url, array $headers = [], array $body = []): array
    {
        return $this->handle(Request::fake($method, $url, $headers, $body));
    }
}
