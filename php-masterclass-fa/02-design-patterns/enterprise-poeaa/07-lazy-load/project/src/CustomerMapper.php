<?php

declare(strict_types=1);

/** Mapper مشتری‌ها */
final class CustomerMapper
{
    public function __construct(
        private readonly InMemoryDatabase $db,
    ) {
    }

    public function findById(int $id): ?Customer
    {
        $row = $this->db->selectById('customers', $id);

        return $row === null
            ? null
            : new Customer((int) $row['id'], $row['name'], $row['email']);
    }
}
