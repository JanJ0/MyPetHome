<?php
declare(strict_types=1);

// Variables del proceso tienen prioridad. En hosting compartido se lee config/local.php directo sin depender de putenv().
function appEnv(string $key, ?string $default = null): ?string
{
    static $local = null;
    if ($local === null) {
        $localFile = __DIR__ . '/local.php';
        $loaded = is_file($localFile) ? require $localFile : [];
        $local = is_array($loaded) ? $loaded : [];
    }

    $value = getenv($key);
    if ($value !== false && $value !== '') {
        return $value;
    }
    if (isset($_ENV[$key]) && is_string($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key]) && is_string($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return $_SERVER[$key];
    }
    if (array_key_exists($key, $local) && is_string($local[$key])) {
        return $local[$key];
    }
    return $default;
}
