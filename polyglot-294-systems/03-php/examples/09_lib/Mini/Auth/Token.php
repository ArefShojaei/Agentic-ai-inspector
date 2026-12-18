<?php
namespace Mini\Auth;

class Token
{
    public static function issue(string $subject): string
    {
        return "tok_" . substr(hash("sha256", $subject . microtime()), 0, 16);
    }
}
