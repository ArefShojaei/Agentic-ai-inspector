<?php

declare(strict_types=1);

require_once __DIR__ . '/DatabaseConnection.php';

/** ریپازیتوری هم فقط به انتزاع تکیه می‌کند، نه به موتور خاص */
final class UserRepository
{
    public function __construct(private readonly DatabaseConnection $connection)
    {
    }

    public function find(int $userId): string
    {
        return $this->connection->query("SELECT * FROM users WHERE id = {$userId}");
    }
}
