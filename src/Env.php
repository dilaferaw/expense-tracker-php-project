<?php
declare(strict_types=1);

if (!defined('APP_BOOTSTRAPPED')) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Reads a .env file and puts each KEY=value line into $_ENV.
 * Real environment variables (already set by the system) are not replaced.
 */
function env_load(string $file): void
{
    if (!is_file($file)) {
        return;
    }
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        if (str_starts_with($line, 'export ')) {
            $line = trim(substr($line, 7));
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $value = trim(substr($line, $pos + 1));
        if ($key === '' || getenv($key) !== false) {
            continue;
        }
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }
        $_ENV[$key] = $value;
    }
}

/**
 * Returns the value of an environment variable, or the default when it is not set.
 */
function env(string $key, string $default = ''): string
{
    $system = getenv($key);
    if ($system !== false) {
        return (string)$system;
    }
    if (array_key_exists($key, $_ENV)) {
        return (string)$_ENV[$key];
    }
    return $default;
}

/**
 * Returns the value of an environment variable as a whole number.
 */
function env_int(string $key, int $default): int
{
    $value = env($key, (string)$default);
    return is_numeric($value) ? (int)$value : $default;
}
