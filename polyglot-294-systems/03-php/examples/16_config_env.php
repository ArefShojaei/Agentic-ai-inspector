<?php
// مثال ۱۶: Configuration System (#9) + Environment System (#10)
// اجرا: php examples/16_config_env.php

// ---------------- Environment (.env) ----------------
function parseEnvFile(string $content): array
{
    $env = [];
    foreach (explode("\n", $content) as $line) {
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

// متغیر واقعی محیط برنده است:
$dotenv = <<<ENV
APP_ENV=development
APP_SECRET="mini-secret"
DB_MAX_POOL=25
ENV;

$ENV = array_merge(parseEnvFile($dotenv), getenv());

// ---------------- Config چندلایه ----------------
final class Config
{
    private array $data = [];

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
}

$config = new Config();
$config->load('app', [
    'name' => 'MiniFW-PHP',
    'env' => $ENV['APP_ENV'] ?? 'production',
    'debug' => ($ENV['APP_ENV'] ?? 'production') !== 'production',
    'secret' => $ENV['APP_SECRET'] ?? 'change-me',
]);
$config->load('database', [
    'driver' => 'sqlite',
    'pool' => ['min' => 1, 'max' => (int) ($ENV['DB_MAX_POOL'] ?? 10)],
]);

echo "app.name: ", $config->get('app.name'), "\n";
echo "app.env: ", $config->get('app.env'), "\n";
echo "app.debug: ", var_export($config->get('app.debug'), true), "\n";
echo "database.pool.max: ", $config->get('database.pool.max'), "\n";
echo "mail.host (گمشده): ", $config->get('mail.host', 'smtp.local'), "\n";

// ⚠️ secret هرگز در خروجی لاگ نشود — فقط وجودش را چک می‌کنیم:
echo "app.secret set? ", $config->get('app.secret') !== null ? 'yes' : 'no', "\n";
