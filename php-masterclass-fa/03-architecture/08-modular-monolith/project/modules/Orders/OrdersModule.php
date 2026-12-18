<?php

declare(strict_types=1);

namespace Modular\Modules\Orders;

use Modular\Modules\Orders\Api\OrdersApi;
use Modular\Shared\Module;
use Modular\Shared\ModuleRegistry;

/**
 * ماژول سفارش‌ها — صاحب مرز «ثبت و تاریخچه‌ی سفارش».
 * برای قیمت به قرارداد کاتالوگ تکیه می‌کند و از انبار هیچ نمی‌داند.
 */
final class OrdersModule implements Module
{
    public function name(): string
    {
        return 'orders';
    }

    public function boot(ModuleRegistry $registry): void
    {
        $repository = new OrderRepository();
        $service = new OrdersService(
            placeOrder: new PlaceOrderService($registry, $repository),
            orders: $repository,
        );

        // تنها درگاه رسمی این ماژول برای بقیه
        $registry->expose(OrdersApi::class, $service);
    }
}
