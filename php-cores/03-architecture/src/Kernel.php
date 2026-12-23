<?php

declare(strict_types=1);

namespace Cores\Architecture;

/**
 * Kernel — هم‌نقش app/Http/Kernel.php لاراول.
 * چرخهٔ کامل: Request → Router → Middleware Pipeline → Controller → Response
 */
final class Kernel
{
    public function __construct(
        private readonly Container $container,
        private readonly Router $router,
    ) {
    }

    /**
     * @param array<int, callable(Request, callable): Response> $middleware
     */
    public function handle(Request $request, array $middleware = []): Response
    {
        $matched = $this->router->match($request->method, $request->path);

        $pipeline = new Pipeline($middleware);

        $handler = $matched['handler'];
        $params  = $matched['params'];

        return $pipeline->handle(
            $request,
            fn (Request $req): Response => $this->invokeHandler($handler, $req, $params),
        );
    }

    /**
     * فراخوانی کنترلر [class, 'method'] یا Closure با تزریق از Container.
     */
    private function invokeHandler(Closure|array $handler, Request $request, array $params): Response
    {
        if ($handler instanceof Closure) {
            return $handler($request);
        }

        [$class, $method] = $handler;

        // کنترلر را از Container بگیر → وابستگی‌های سازنده‌اش تزریق می‌شود
        $controller = $this->container->make($class);

        $response = $controller->{$method}($request, $params);

        if (!$response instanceof Response) {
            throw new \RuntimeException("{$class}::{$method} باید Response برگرداند");
        }

        return $response;
    }
}
