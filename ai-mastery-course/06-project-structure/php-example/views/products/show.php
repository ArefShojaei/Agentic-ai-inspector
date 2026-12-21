<?php

// Single product details view
// ویوی جزئیات یک محصول

?>
<?php if ($product === null): ?>
    <h1>محصول یافت نشد</h1>
    <p>محصولی با این شناسه وجود ندارد. <a href="/products">بازگشت به فهرست</a></p>
<?php else: ?>
    <h1><?= e($product['name']) ?></h1>
    <table>
        <tr>
            <th>شناسه</th>
            <td><?= e((string) $product['id']) ?></td>
        </tr>
        <tr>
            <th>قیمت</th>
            <td><?= e(number_format((int) $product['price'])) ?> تومان</td>
        </tr>
    </table>
    <p><a href="/products">بازگشت به فهرست</a></p>
<?php endif; ?>
