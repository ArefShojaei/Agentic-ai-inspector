<?php

// Product pages controller: list + details
// کنترلر صفحات محصول: فهرست + جزئیات

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Database;
use App\Models\Product;

class ProductController
{
    // Product list page
    // صفحه فهرست محصولات
    public function index(): string
    {
        // Model talks to the database, controller only coordinates
        // مدل با دیتابیس کار می‌کند، کنترلر فقط هماهنگ می‌کند
        $product = new Product(Database::pdo());
        $products = $product->findAll();

        return App::render('products/index.php', [
            'title' => 'فهرست محصولات',
            'products' => $products,
        ]);
    }

    // Single product details (id comes from the URL)
    // جزئیات یک محصول (شناسه از URL می‌آید)
    public function show(int $id): string
    {
        $product = new Product(Database::pdo());
        $row = $product->findById($id);

        // Unknown id: answer 404, the view shows the message
        // شناسه نامعتبر: پاسخ 404 و نمایش پیام توسط ویو
        if ($row === null) {
            http_response_code(404);
        }

        return App::render('products/show.php', [
            'title' => $row['name'] ?? 'محصول یافت نشد',
            'product' => $row,
        ]);
    }
}
