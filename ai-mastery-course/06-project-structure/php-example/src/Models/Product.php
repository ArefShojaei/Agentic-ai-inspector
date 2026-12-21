<?php

// Product model: all data access for the products table
// مدل Product: همه دسترسی‌های داده به جدول products

declare(strict_types=1);

namespace App\Models;

use PDO;

class Product
{
    public function __construct(private PDO $pdo)
    {
    }

    // Return every product ordered by id
    // همه محصولات را مرتب‌شده بر اساس id برمی‌گرداند
    public function findAll(): array
    {
        $stmt = $this->pdo->query('SELECT id, name, price FROM products ORDER BY id');

        return $stmt->fetchAll();
    }

    // Return one product by id, or null when not found (prepared statement)
    // یک محصول را با id برمی‌گرداند و اگر نبود null (دستور آماده)
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, price FROM products WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }
}
