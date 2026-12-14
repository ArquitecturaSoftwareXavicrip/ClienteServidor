<?php

/**
 * Controlador base para los módulos CRUD del gimnasio
 *
 * Flujo Cliente-Servidor (igual que DietController):
 * 1. CLIENTE envía petición HTTP → SERVIDOR (este controlador)
 * 2. SERVIDOR valida (tipos, rangos, opciones) y aplica las REGLAS DE NEGOCIO de cada módulo
 * 3. SERVIDOR guarda con el MODELO (prepared statements) y responde con HTML o una redirección (PRG)
 *
 * El CLIENTE (navegador) solo muestra formularios y tablas: no valida ni calcula nada.
 * Cada módulo declara sus campos en fields() y sus reglas en businessRules().
 */

require_once __DIR__ . '/../models/BaseModel.php';
require_once __DIR__ . '/../models/Member.php';

abstract class BaseCrudController
{
    /** Valor de ?controller= del módulo (p. ej. 'service') */
    abstract protected function module(): string;

    /** Título del módulo para las vistas */
    abstract protected function title(): string;

    /** Nombre en singular (p. ej. 'servicio') */
    abstract protected function singular(): string;

    abstract protected function model(): BaseModel;

    /**
     * Campos del formulario: nombre => [label, type, required, min, max, options]
     * Tipos: text, textarea, int, decimal, select, date, member, bool
     *
     * @return array<string, array<string, mixed>>
     */
    abstract protected function fields(): array;

    /**
     * Columnas del listado: clave de la fila => encabezado
     *
     * @return array<string, string>
     */
    abstract protected function listColumns(): array;

    /** ¿Se permite editar registros? (Accesos es una bitácora: no se edita) */
    protected function allowEdit(): bool
    {
        return true;
    }

    /** ¿El módulo tiene una vista de detalle (action=show)? */
    protected function hasShow(): bool
    {
        return false;
    }

    /**
     * SERVIDOR: Reglas de negocio propias del módulo (se ejecutan después de la validación de tipos)
     *
     * @param array<string, mixed> $data Datos ya convertidos y validados
     * @param array<string, string> $errors Errores encontrados hasta ahora
     * @return array<string, string>
     */
    protected function businessRules(array $data, array $errors, ?int $id): array
    {
        return $errors;
    }

    /**
     * SERVIDOR: Agrega valores calculados a cada fila del listado (estados, etiquetas)
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    protected function decorate(array $row): array
    {
        return $row;
    }

    /**
     * SERVIDOR: Indicadores calculados que se muestran sobre la tabla
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, string>
     */
    protected function summary(array $rows): array
    {
        return [];
    }

    // ------------------------------------------------------------------
    // Acciones HTTP
    // ------------------------------------------------------------------

    /** GET: listado */
    public function index(): void
    {
        $rows = array_map([$this, 'decorate'], $this->model()->getAll());
        $summary = $this->summary($rows);
        $this->render('crud/index', ['rows' => $rows, 'summary' => $summary]);
    }

    /** GET: formulario de creación */
    public function create(): void
    {
        $this->renderForm('store', $this->defaults(), [], null);
    }

    /** POST: crear */
    public function store(): void
    {
        $this->requireValidPost();
        [$form, $data, $errors] = $this->validate($_POST, null);

        if (empty($errors)) {
            $this->model()->create($data);
            $this->redirect('index&success=created');
        }
        $this->renderForm('store', $form, $errors, null);
    }

    /** GET: formulario de edición */
    public function edit(): void
    {
        if (!$this->allowEdit()) {
            $this->redirect('index&error=invalid_request');
        }
        $id = $this->intParam($_GET['id'] ?? null);
        $row = $id === null ? false : $this->model()->getById($id);
        if ($row === false) {
            $this->redirect('index&error=not_found');
        }
        $this->renderForm('update', $this->fromRow($row), [], $id);
    }

    /** POST: actualizar */
    public function update(): void
    {
        $this->requireValidPost();
        if (!$this->allowEdit()) {
            $this->redirect('index&error=invalid_request');
        }
        $id = $this->intParam($_POST['id'] ?? null);
        if ($id === null || $this->model()->getById($id) === false) {
            $this->redirect('index&error=not_found');
        }
        [$form, $data, $errors] = $this->validate($_POST, $id);

        if (empty($errors)) {
            $this->model()->update($id, $data);
            $this->redirect('index&success=updated');
        }
        $this->renderForm('update', $form, $errors, $id);
    }

    /** POST: eliminar */
    public function delete(): void
    {
        $this->requireValidPost();
        $id = $this->intParam($_POST['id'] ?? null);

        if ($id !== null && $this->model()->delete($id)) {
            $this->redirect('index&success=deleted');
        }
        $this->redirect('index&error=delete_failed');
    }

    // ------------------------------------------------------------------
    // Validación en el SERVIDOR (autoridad sobre los datos)
    // ------------------------------------------------------------------

    /**
     * @param array<string, mixed> $input Datos crudos del CLIENTE ($_POST)
     * @return array{0: array<string, string>, 1: array<string, mixed>, 2: array<string, string>}
     */
    protected function validate(array $input, ?int $id): array
    {
        $form = [];
        $data = [];
        $errors = [];

        foreach ($this->fields() as $name => $field) {
            $type = $field['type'];
            $label = $field['label'];
            $required = !empty($field['required']);

            if ($type === 'bool') {
                $form[$name] = isset($input[$name]) ? '1' : '0';
                $data[$name] = $form[$name] === '1' ? 'true' : 'false';
                continue;
            }

            $raw = $input[$name] ?? '';
            $value = is_string($raw) ? trim($raw) : '';
            $form[$name] = $value;

            if ($value === '') {
                if ($required) {
                    $errors[$name] = $label . ' es obligatorio';
                }
                $data[$name] = null;
                continue;
            }

            switch ($type) {
                case 'text':
                case 'textarea':
                    $max = (int) ($field['max'] ?? ($type === 'text' ? 100 : 1000));
                    if (mb_strlen($value) > $max) {
                        $errors[$name] = $label . ': máximo ' . $max . ' caracteres';
                    }
                    if (isset($field['pattern']) && !preg_match($field['pattern'], $value)) {
                        $errors[$name] = $label . ': ' . ($field['patternMessage'] ?? 'formato no válido');
                    }
                    $data[$name] = $value;
                    break;

                case 'int':
                    $min = (int) ($field['min'] ?? 0);
                    $max = (int) ($field['max'] ?? PHP_INT_MAX);
                    $range = ['options' => ['min_range' => $min, 'max_range' => $max]];
                    $number = filter_var($value, FILTER_VALIDATE_INT, $range);
                    if ($number === false) {
                        $errors[$name] = $label . ': entero entre ' . $min . ' y ' . $max;
                    }
                    $data[$name] = $number === false ? null : $number;
                    break;

                case 'decimal':
                    $min = (float) ($field['min'] ?? 0);
                    $max = (float) ($field['max'] ?? 1000000);
                    if (!preg_match('/^\d+(\.\d{1,2})?$/', $value) || (float) $value < $min || (float) $value > $max) {
                        $errors[$name] = $label . ': número entre ' . $min . ' y ' . $max . ' (máx. 2 decimales)';
                    }
                    $data[$name] = $value;
                    break;

                case 'select':
                    if (!array_key_exists($value, $field['options'])) {
                        $errors[$name] = $label . ': opción no válida';
                    }
                    $data[$name] = $value;
                    break;

                case 'date':
                    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    if ($date === false || $date->format('Y-m-d') !== $value) {
                        $errors[$name] = $label . ': fecha no válida (AAAA-MM-DD)';
                    }
                    $data[$name] = $value;
                    break;

                case 'member':
                    $memberId = $this->intParam($value);
                    if ($memberId === null || (new Member())->getById($memberId) === false) {
                        $errors[$name] = 'El miembro seleccionado no existe';
                    }
                    $data[$name] = $memberId;
                    break;

                default:
                    $errors[$name] = $label . ': tipo de campo desconocido';
            }
        }

        $errors = $this->businessRules($data, $errors, $id);
        return [$form, $data, $errors];
    }

    // ------------------------------------------------------------------
    // Utilidades del SERVIDOR
    // ------------------------------------------------------------------

    /**
     * @return array<string, string>
     */
    protected function defaults(): array
    {
        $form = [];
        foreach ($this->fields() as $name => $field) {
            $form[$name] = (string) ($field['default'] ?? '');
        }
        return $form;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, string>
     */
    protected function fromRow(array $row): array
    {
        $form = [];
        foreach ($this->fields() as $name => $field) {
            $value = $row[$name] ?? '';
            if ($field['type'] === 'bool') {
                $form[$name] = ($value === true || $value === 't' || $value === '1' || $value === 1) ? '1' : '0';
            } else {
                $form[$name] = (string) $value;
            }
        }
        return $form;
    }

    /**
     * Opciones de cada campo select/member para la VISTA
     *
     * @return array<string, array<string, string>>
     */
    protected function options(): array
    {
        $options = [];
        $members = null;
        foreach ($this->fields() as $name => $field) {
            if ($field['type'] === 'select') {
                $options[$name] = $field['options'];
            } elseif ($field['type'] === 'member') {
                if ($members === null) {
                    $members = [];
                    foreach ((new Member())->getAll() as $member) {
                        $members[(string) $member['id']] = $member['name'] . ' - ' . $member['email'];
                    }
                }
                $options[$name] = $members;
            }
        }
        return $options;
    }

    /**
     * @param array<string, string> $form
     * @param array<string, string> $errors
     */
    protected function renderForm(string $action, array $form, array $errors, ?int $id): void
    {
        $this->render('crud/form', [
            'formAction' => $action,
            'form' => $form,
            'errors' => $errors,
            'id' => $id,
            'options' => $this->options(),
        ]);
    }

    /**
     * Genera la respuesta HTML con una vista (las variables quedan disponibles en la VISTA)
     *
     * @param array<string, mixed> $vars
     */
    protected function render(string $view, array $vars): void
    {
        $module = $this->module();
        $title = $this->title();
        $singular = $this->singular();
        $fields = $this->fields();
        $columns = $this->listColumns();
        $allowEdit = $this->allowEdit();
        $hasShow = $this->hasShow();
        $csrfToken = $this->csrfToken();
        extract($vars, EXTR_SKIP);
        require __DIR__ . '/../views/' . $view . '.php';
    }

    /**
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
    protected function requireValidPost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->redirect('index&error=invalid_request');
        }
        $this->startSession();
        $sent = $_POST['csrf_token'] ?? '';
        $expected = $_SESSION['csrf_token'] ?? '';
        if (!is_string($sent) || !is_string($expected) || $expected === '' || !hash_equals($expected, $sent)) {
            $this->redirect('index&error=invalid_request');
        }
    }

    /**
     * SERVIDOR: Redirige al CLIENTE dentro del módulo (patrón POST-Redirect-GET)
     *
     * @return never
     */
    protected function redirect(string $query): void
    {
        header('Location: /index.php?controller=' . $this->module() . '&action=' . $query);
        exit;
    }
}
