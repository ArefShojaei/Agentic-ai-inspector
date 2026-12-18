<?php

declare(strict_types=1);

require_once __DIR__ . '/DatabaseConnection.php';

final class PostgreSQLDatabase implements DatabaseConnection
{
    public function query(string $sql): string
    {
        return "[PostgreSQL] اجرای: {$sql}";
    }
}
