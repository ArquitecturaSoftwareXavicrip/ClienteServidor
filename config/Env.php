<?php

declare(strict_types=1);

/**
 * Cargador ligero de variables de entorno sin dependencias externas.
 *
 * Lee primero las variables reales del proceso (PHP-FPM, Docker, CI) y,
 * opcionalmente, carga un archivo .env local sin sobrescribir variables
 * ya definidas por el entorno de ejecución.
 */
class Env
{
    private static bool $loaded = false;

    /**
     * Carga variables desde un archivo .env si existe.
     */
    public static function load(?string $filePath = null): void
    {
        if (self::$loaded) {
            return;
        }

        self::$loaded = true;
        $path = $filePath ?? dirname(__DIR__) . '/.env';

        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $separatorPos = strpos($trimmed, '=');
            if ($separatorPos === false) {
                continue;
            }

            $name = trim(substr($trimmed, 0, $separatorPos));
            $value = trim(substr($trimmed, $separatorPos + 1));

            if ($name === '' || preg_match('/^[A-Z0-9_]+$/', $name) !== 1) {
                continue;
            }

            if (
                strlen($value) >= 2
                && (
                    ($value[0] === '"' && $value[strlen($value) - 1] === '"')
                    || ($value[0] === "'" && $value[strlen($value) - 1] === "'")
                )
            ) {
                $value = substr($value, 1, -1);
            }

            if (getenv($name) === false && !array_key_exists($name, $_ENV)) {
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
                putenv($name . '=' . $value);
            }
        }
    }

    /**
     * Obtiene una variable de entorno o el valor por defecto.
     */
    public static function get(string $key, string $default = ''): string
    {
        self::load();

        $value = getenv($key);
        if ($value !== false) {
            return (string) $value;
        }

        if (isset($_ENV[$key]) && is_string($_ENV[$key])) {
            return $_ENV[$key];
        }

        if (isset($_SERVER[$key]) && is_string($_SERVER[$key])) {
            return $_SERVER[$key];
        }

        return $default;
    }

    /**
     * Obtiene una variable de entorno interpretada como booleano.
     */
    public static function getBool(string $key, bool $default = false): bool
    {
        $raw = strtolower(trim(self::get($key, $default ? 'true' : 'false')));
        return in_array($raw, ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Reinicia el estado cargado (útil en pruebas unitarias).
     */
    public static function reset(): void
    {
        self::$loaded = false;
    }
}
