<?php

declare(strict_types=1);

/**
 * کنترلر سفارش: ثبت نهایی سبد خرید.
 */
final class OrderController
{
    private int $sequence = 1;

    public function __construct(
        private readonly Cart $cart,
        private readonly View $view,
    ) {
    }

    /** POST /checkout — سفارش را از سبد می‌سازد، سبد را خالی و صفحه‌ی موفقیت را نشان می‌دهد */
    public function checkout(): string
    {
        if ($this->cart->isEmpty()) {
            return $this->view->render('cart/index', [
                'cart' => $this->cart,
                'notice' => 'سبد خرید خالی است؛ ابتدا کتابی انتخاب کنید.',
                'title' => 'سبد خرید',
            ]);
        }

        $order = Order::fromCart($this->cart, $this->sequence++);
        $this->cart->clear();

        return $this->view->render('order/success', [
            'order' => $order,
            'title' => 'سفارش ثبت شد',
        ]);
    }
}
