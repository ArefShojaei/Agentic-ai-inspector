<?php

// Route map: URL pattern => controller + method
// نقشه مسیرها: الگوی URL => کنترلر + متد

return [
    // Home page / صفحه اصلی
    '/' => ['controller' => 'HomeController', 'method' => 'index'],

    // Product list / فهرست محصولات
    '/products' => ['controller' => 'ProductController', 'method' => 'index'],

    // Product details; {id} only matches digits
    // جزئیات محصول؛ {id} فقط با عدد تطبیق می‌شود
    '/products/{id}' => ['controller' => 'ProductController', 'method' => 'show'],
];
