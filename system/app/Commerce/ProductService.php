<?php

/**
 * فروشگاه (Commerce) — سمت کاتالوگ
 * --------------------------------------
 * Product + Inventory + Cart + Coupon
 *
 * نکته‌ی معماری:
 *   Cart به Session/Cookie وابسته نیست — یک CartId (کوکی یا دیتابیس) می‌گیرد؛
 *   پس هم مهمان می‌تواند سبد بریزد و بعد از لاگین ادغام شود.
 *
 * Inventory (موجودی):
 *   رزرو آتمیک — «موجود» و «رزروشده» دو عدد جدا هستند؛
 *   رزرو با UPDATE ... WHERE qty >= n اتمیک انجام می‌شود (بدون race condition)
 */

declare(strict_types=1);

namespace App\Commerce;

use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
use App\Database\Connection;

/** کاتالوگ محصول */
final class ProductService
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function create(array $data): array
    {
        $this->assertValid($data);

        $this->connection->execute(
            'INSERT INTO products (title, slug, description, price, category_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, datetime(\'now\'), datetime(\'now\'))',
            [
                (string) $data['title'],
                \App\Utils\Str::slug((string) $data['title']),
                (string) ($data['description'] ?? ''),
                (int) $data['price'],
                $data['category_id'] ?? null,
            ]
        );

        $id = $this->connection->lastInsertId();

        if (($data['stock'] ?? 0) > 0) {
            $this->connection->execute(
                'INSERT INTO inventory (product_id, quantity, reserved) VALUES (?, ?, 0)',
                [$id, (int) $data['stock']]
            );
        }

        return $this->find($id);
    }

    public function find(int $productId): array
    {
        return $this->connection->selectOne(
            'SELECT p.*, COALESCE(i.quantity, 0) AS stock, COALESCE(i.reserved, 0) AS reserved
             FROM products p LEFT JOIN inventory i ON i.product_id = p.id
             WHERE p.id = ? AND p.deleted_at IS NULL',
            [$productId]
        ) ?? [];
    }

    public function findOrFail(int $productId): array
    {
        $product = $this->find($productId);
        if ($product === []) {
            throw new NotFoundException("Product [{$productId}] not found.");
        }
        return $product;
    }

    public function available(?int $categoryId = null): array
    {
        $sql = 'SELECT p.id, p.title, p.slug, p.price, COALESCE(i.quantity, 0) - COALESCE(i.reserved, 0) AS available
                FROM products p LEFT JOIN inventory i ON i.product_id = p.id
                WHERE p.deleted_at IS NULL';
        $bindings = [];

        if ($categoryId !== null) {
            $sql .= ' AND p.category_id = ?';
            $bindings[] = $categoryId;
        }

        return $this->connection->select($sql . ' ORDER BY p.id DESC', $bindings);
    }

    private function assertValid(array $data): void
    {
        $errors = [];
        if (trim((string) ($data['title'] ?? '')) === '') {
            $errors['title'] = ['عنوان محصول الزامی است.'];
        }
        if (($data['price'] ?? 0) < 0) {
            $errors['price'] = ['قیمت نمی‌تواند منفی باشد.'];
        }
        if ($errors !== []) {
            throw ValidationException::withErrors($errors);
        }
    }
}
