<?php

declare(strict_types=1);

namespace Shop\Adapters\In\Web;

use Shop\Entities\Exception\BookNotFoundException;
use Shop\Entities\Exception\OutOfStockException;
use Shop\Entities\OrderStatus;
use Shop\UseCases\PlaceOrderCommand;
use Shop\UseCases\PlaceOrderResult;
use Shop\UseCases\Port\In\PlaceOrderInputPort;

/**
 * آداپتور ورودی وب (شبیه‌سازی‌شده) — معادل Controller در لاراول.
 * وظیفه‌اش فقط ترجمه است: درخواست HTTP → فرمان UseCase، و خروجی UseCase → پاسخ HTTP.
 * به هیچ موجودیت دامنه‌ای وابسته نیست؛ فقط پورت ورودی و DTOها.
 */
final class OrderController
{
    public function __construct(
        private readonly PlaceOrderInputPort $placeOrder, // فقط پورت ورودی، نه کلاس concrete
    ) {
    }

    /**
     * شبیه‌سازی POST /orders — ورودی: داده‌ی فرم، خروجی: پاسخ «رندرشده».
     *
     * @param array{customer?: string, items?: array<int, int>, card?: string} $request
     */
    public function store(array $request): string
    {
        // اعتبارسنجی ورودی: دغدغه‌ی وب است، نه دامنه
        $customer = (string) ($request['customer'] ?? '');
        $items = (array) ($request['items'] ?? []);
        $card = (string) ($request['card'] ?? '');

        if ($customer === '' || $items === [] || $card === '') {
            return $this->response(422, 'درخواست نامعتبر: نام مشتری، حداقل یک کتاب و شماره کارت لازم است.');
        }

        try {
            // ترجمه‌ی درخواست وب به فرمان دامنه (نام‌دارخوان)
            $result = $this->placeOrder->handle(new PlaceOrderCommand(
                customer: $customer,
                quantities: $items,
                cardToken: $card,
            ));
        } catch (BookNotFoundException | OutOfStockException $e) {
            // خطای دامنه → خطای HTTP؛ ترجمه‌ی خطا هم وظیفه‌ی آداپتور است
            return $this->response(409, $e->getMessage());
        }

        return $this->response(
            $result->succeeded() ? 200 : 402,
            $result->succeeded()
                ? $this->renderSuccess($result)
                : "پرداخت سفارش {$result->orderId} ناموفق بود؛ وضعیت سفارش: {$result->status->label()}.",
        );
    }

    private function renderSuccess(PlaceOrderResult $result): string
    {
        return "سفارش {$result->orderId} برای {$result->customer} ثبت و پرداخت شد"
            . " — {$result->itemCount} کتاب، مبلغ {$result->formattedTotal()}";
    }

    /** پاسخ HTTP شبیه‌سازی‌شده */
    private function response(int $status, string $body): string
    {
        return "HTTP {$status} | {$body}";
    }
}
