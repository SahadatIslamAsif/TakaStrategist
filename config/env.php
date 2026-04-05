<?php
// Loads .env file into $_ENV and getenv().
// Usage: $host = env('DB_HOST', 'localhost');
// Priority: real environment variable > .env file > default

function loadEnv(string $path): void {
    if (!file_exists($path)) return;

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;

        $parts = explode('=', $line, 2);
        if (count($parts) !== 2) continue;

        $key   = trim($parts[0]);
        $value = trim($parts[1]);

        // Strip surrounding quotes
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        // Do not overwrite existing environment variables
        if (!isset($_ENV[$key]) && getenv($key) === false) {
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

// Returns env value with optional default. Casts 'true', 'false', 'null' strings.
function env(string $key, mixed $default = null): mixed {
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false || $value === null) return $default;
    return match(strtolower((string)$value)) {
        'true'  => true,
        'false' => false,
        'null'  => null,
        default => $value,
    };
}

// Load .env from the project root (one level up from /config/)
loadEnv(dirname(__DIR__) . '/.env');
?>
