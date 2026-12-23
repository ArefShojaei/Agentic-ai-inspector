<?php

declare(strict_types=1);

namespace Cores\Architecture;

/**
 * سرویس دامنه — کنترلر فقط «هماهنگی» می‌کند؛ منطق اینجاست.
 * به نوبهٔ خود به یک درگاه داده وابسته است (قرارداد، نه پیاده‌سازی).
 */
final class OrderService
{
    public function __construct(
        private readonly OrderRepository $repository,
    ) {
    }

    public function findOrder(string $id): ?array
    {
        return $this->repository->findById($id);
    }

    public function placeOrder(array $payload): array
    {
        $id = $this->repository->nextId();

        return $this->repository->save([
            'id'     => $id,
            'customer' => (string) ($payload['customer'] ?? ''),
            'total'  => (int) ($payload['total'] ?? 0),
            'status' => 'pending',
        ]);
    }
}

/**
 * قرارداد داده (Dependency Inversion — لایهٔ بالا قرارداد را تعریف می‌کند)
 */
interface OrderRepository
{
    /** @return array<string,mixed>|null */
    public function findById(string $id): ?array;

    /** @return array<string,mixed> */
    public function save(array $order): array;

    public function nextId(): string;
}

/**
 * پیاده‌سازی درون‌حافظه برای دمو — در برنامهٔ واقعی Eloquent می‌نشیند.
 */
final class InMemoryOrderRepository implements OrderRepository
{
    /** @var array<string, array<string,mixed>> */
    private array $orders = [];

    public function __construct()
    {
        // دادهٔ نمونه
        $this->orders['100'] = ['id' => '100', 'customer' => 'Sara', 'total' => 250000, 'status' => 'paid'];
    }

    public function findById(string $id): ?array
    {
        return $this->orders[$id] ?? null;
    }

    public function save(array $order): array
    {
        $this->orders[(string) $order['id']] = $order;

        return $order;
    }

    public function nextId(): string
    {
        return (string) (100 + count($this->orders));
    }
}

/**
 * Controller نازک: هیچ منطق، فقط هماهنگی request → service → response
 */
final class OrderController
{
    public function __construct(
        private readonly OrderService $service, // تزریق از Container
    ) {
    }

    /** GET /orders/{id} */
    public function show(Request $request, array $params): Response
    {
        $order = $this->service->findOrder($params['id']);

        return $order !== null
            ? Response::json($order)
            : Response::json(['error' => 'سفارش یافت نشد'], 404);
    }

    /** POST /orders */
    public function store(Request $request, array $params): Response
    {
        $order = $this->service->placeOrder($request->payload);

        return Response::json($order, 201)->withHeader('Location', '/orders/' . $order['id']);
    }

    /** GET /health */
    public function health(Request $request, array $params): Response
    {
        return Response::json(['status' => 'ok']);
    }
}
