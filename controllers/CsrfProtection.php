<?php

/**
 * Protección compartida para los controladores heredados (Miembros, Clases, Pagos, Instructores)
 *
 * SERVIDOR: mismas reglas que DietController y BaseCrudController:
 * - store/update/delete solo por POST y con token CSRF guardado en la sesión del SERVIDOR.
 * - IDs convertidos y validados como enteros positivos.
 */
trait CsrfProtection
{
    /** SERVIDOR: Inicia la sesión PHP (necesaria para el token CSRF) */
    protected function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'use_strict_mode' => true
            ]);
        }
    }

    /** SERVIDOR: Token CSRF de la sesión (lo crea si no existe) */
    protected function csrfToken(): string
    {
        $this->startSession();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /** SERVIDOR: Rechaza la petición si no es POST o si el token CSRF no coincide */
    protected function requireValidPost(string $module): void
    {
        $sent = $_POST['csrf_token'] ?? '';
        $valid = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
        if ($valid) {
            $this->startSession();
            $expected = $_SESSION['csrf_token'] ?? '';
            $valid = is_string($sent) && is_string($expected) && $expected !== '' && hash_equals($expected, $sent);
        }
        if (!$valid) {
            header('Location: /index.php?controller=' . $module . '&action=index&error=invalid_request');
            exit;
        }
    }

    /**
     * SERVIDOR: Convierte un ID recibido del CLIENTE en entero positivo (o null si no es válido)
     *
     * @param mixed $value
     */
    protected function intParam($value): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }
}
