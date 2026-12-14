<?php

declare(strict_types=1);

/**
 * Validadores estrictos de entrada en el servidor.
 */
class Validator
{
    /**
     * Valida que un valor represente un entero estrictamente positivo (> 0).
     *
     * @param mixed $value
     */
    public static function positiveInt($value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || preg_match('/^[1-9][0-9]*$/', $trimmed) !== 1) {
            return null;
        }

        $parsed = filter_var($trimmed, FILTER_VALIDATE_INT);
        if ($parsed === false || $parsed <= 0) {
            return null;
        }

        return (int) $parsed;
    }

    /**
     * Valida un número decimal estrictamente mayor a 0 con hasta 2 decimales.
     *
     * @param mixed $value
     */
    public static function positiveDecimal($value): ?float
    {
        $parsed = self::nonNegativeDecimal($value);
        if ($parsed === null || $parsed <= 0.0) {
            return null;
        }

        return $parsed;
    }

    /**
     * Valida un número decimal mayor o igual a 0 con hasta 2 decimales.
     *
     * @param mixed $value
     */
    public static function nonNegativeDecimal($value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        if (!is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || preg_match('/^\d+(\.\d{1,2})?$/', $trimmed) !== 1) {
            return null;
        }

        $floatVal = (float) $trimmed;
        return $floatVal >= 0.0 ? $floatVal : null;
    }

    /**
     * Normaliza una cadena de texto eliminando espacios extremos.
     *
     * @param mixed $value
     */
    public static function trimmedString($value): string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return '';
        }

        return trim((string) $value);
    }

    /**
     * Verifica la longitud en caracteres UTF-8.
     */
    public static function lengthBetween(string $value, int $min, int $max): bool
    {
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        return $length >= $min && $length <= $max;
    }

    /**
     * Verifica si el correo tiene formato válido y longitud permitida.
     */
    public static function isValidEmail(string $email, int $maxLength = 100): bool
    {
        if ($email === '' || !self::lengthBetween($email, 5, $maxLength)) {
            return false;
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Valida estrictamente una fecha en formato YYYY-MM-DD.
     */
    public static function isValidDate(string $date): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return false;
        }

        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }

    /**
     * Valida estrictamente una hora en formato HH:MM o HH:MM:SS.
     */
    public static function isValidTime(string $time): bool
    {
        if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time) !== 1) {
            return false;
        }

        $format = strlen($time) === 5 ? '!H:i' : '!H:i:s';
        $dt = DateTimeImmutable::createFromFormat($format, $time);
        return $dt !== false && $dt->format(substr($format, 1)) === $time;
    }

    /**
     * Verifica que un valor pertenezca a una lista blanca estricta.
     *
     * @param array<int, string> $allowed
     */
    public static function inWhitelist(string $value, array $allowed): bool
    {
        return in_array($value, $allowed, true);
    }

    /**
     * Verifica política mínima de contraseña (mínimo 8 caracteres, letras y números).
     */
    public static function isStrongPassword(string $password): bool
    {
        if (strlen($password) < 8 || strlen($password) > 128) {
            return false;
        }

        return preg_match('/[A-Za-z]/', $password) === 1 && preg_match('/[0-9]/', $password) === 1;
    }
}
