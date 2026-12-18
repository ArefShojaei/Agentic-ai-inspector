<?php
namespace Mini\Repo;

class UserRepository
{
    public function find(int $id): ?array
    {
        $users = [1 => ["id" => 1, "name" => "سارا"], 2 => ["id" => 2, "name" => "علی"]];
        return $users[$id] ?? null;
    }
}
