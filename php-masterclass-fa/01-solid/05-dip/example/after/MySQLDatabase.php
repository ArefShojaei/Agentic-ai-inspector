<?php

declare(strict_types=1);

require_once __DIR__ . '/DatabaseConnection.php';

final class MySQLDatabase implements DatabaseConnection
{
    public function query(string $sql): string
    {
        return "[MySQL] اجرای: {$sql}";
    }
}
