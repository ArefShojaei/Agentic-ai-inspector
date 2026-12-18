<?php

declare(strict_types=1);

namespace Mini\Config;

/**
 * Configuration System (#9) + Environment System (#10)
 * فایل .env را می‌خواند (متغیر واقعی محیط اولویت دارد) و config چندلایه با dot-notation.
 */
final class Config
{
    private array $data = [];
    private bool $booted = false;

    public function bootstrap(string $baseDir, string $envFile = '.env'): void
    {
        if ($this->booted) return;
        $env = self::parseEnvFile($baseDir . '/' . $envFile);
        $env = array_merge($env, getenv());     // متغیر واقعی محیط برنده است

        $this->load('app', [
            'name' => 'MiniFW-PHP',
            'env' => $env['APP_ENV'] ?? 'development',
            'debug' => ($env['APP_ENV'] ?? 'development') !== 'production',
            'secret' => $env['APP_SECRET'] ?? 'dev-secret',
        ]);
        $this->load('http', ['rateLimit' => ['max' => 100, 'windowMs' => 60000]]);
        $this->booted = true;
    }

    /** @return array<string, string> */
    public static function parseEnvFile(string $path): array
    {
        if (!is_file($path)) return [];
        $env = [];
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;
            $eq = strpos($line, '=');
            if ($eq === false) continue;
            $key = trim(substr($line, 0, $eq));
            $val = trim(substr($line, $eq + 1));
            if (preg_match('/^(["\'])(.*)\1$/', $val, $m)) $val = $m[2];
            $env[$key] = $val;
        }
        return $env;
    }

    public function load(string $key, array $values): static
    {
        $this->data[$key] = array_merge($this->data[$key] ?? [], $values);
        return $this;
    }

    public function get(string $path, mixed $fallback = null): mixed
    {
        $node = $this->data;
        foreach (explode('.', $path) as $part) {
            if (!is_array($node) || !array_key_exists($part, $node)) return $fallback;
            $node = $node[$part];
        }
        return $node ?? $fallback;
    }

    public function all(): array
    {
        return $this->data;
    }
}
