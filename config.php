<?php
/**
 * Loads local environment variables from .env without requiring external packages.
 * The .env file is intentionally ignored by Git; use .env.example as its template.
 */
function app_env(string $key, ?string $default = null): ?string
{
    static $environment = null;

    if ($environment === null) {
        $environment = [];
        $envFile = __DIR__ . DIRECTORY_SEPARATOR . '.env';

        if (is_readable($envFile)) {
            $values = parse_ini_file($envFile, false, INI_SCANNER_RAW);
            if (is_array($values)) {
                $environment = $values;
            }
        }
    }

    $value = getenv($key);
    if ($value !== false) {
        return $value;
    }

    return $environment[$key] ?? $default;
}
