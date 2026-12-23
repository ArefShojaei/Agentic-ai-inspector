<?php

// فایل «خراب» نمونه — عمداً پر از نقض قواعد کیفیت است؛ اجرا نمی‌شود.

$total = calculate_total_price($items);   // TODO: تخفیف اعمال شود

function calculate_total_price($items)
{
    $total = 0;
    foreach ($items as $item) {
        $total += $item['price'] * $item['qty'];  // FIXME: مالیات اضافه نشده
    }
    var_dump($total);
    return $total;
}

function send_order_email_to_customer($order)   // اسم snake_case → camelCase
{
    print_r($order);
    return true;
}

$notes = 'این خط عمداً خیلی طولانی است تا قاعدهٔ طول خط فعال شود و لینتر بتواند آن را گزارش کند که طولش از حد مجاز یعنی صد و بیست کاراکتر بیشتر شده است.';
