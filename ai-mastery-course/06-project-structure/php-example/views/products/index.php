<?php

// Product list view (table)
// ویوی فهرست محصولات (جدول)

?>
<h1>فهرست محصولات</h1>
<table>
    <thead>
    <tr>
        <th>شناسه</th>
        <th>نام</th>
        <th>قیمت (تومان)</th>
        <th></th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($products as $product): ?>
        <tr>
            <td><?= e((string) $product['id']) ?></td>
            <td><?= e($product['name']) ?></td>
            <td><?= e(number_format((int) $product['price'])) ?></td>
            <td><a href="/products/<?= (int) $product['id'] ?>">جزئیات</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
