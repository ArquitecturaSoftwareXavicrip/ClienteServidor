<?php
/**
 * Vista genérica: listado de un módulo CRUD
 *
 * CLIENTE: Solo muestra los datos y estados que el SERVIDOR ya calculó.
 * Variables del SERVIDOR (BaseCrudController): $module, $title, $singular, $fields,
 * $columns, $rows, $summary, $allowEdit, $hasShow, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';

/**
 * Texto de una celda: traduce opciones y booleanos que vienen del SERVIDOR
 *
 * @param mixed $value
 * @param array<string, mixed>|null $field
 */
$cellText = static function ($value, ?array $field): string {
    if ($value === null || $value === '') {
        return '—';
    }
    if ($field !== null && $field['type'] === 'bool') {
        return ($value === true || $value === 't' || $value === '1') ? 'Sí' : 'No';
    }
    if ($field !== null && $field['type'] === 'select') {
        return (string) ($field['options'][(string) $value] ?? $value);
    }
    return (string) $value;
};
?>

<h2><?php echo htmlspecialchars($title); ?></h2>

<!-- CLIENTE: Botón que envía una petición GET al SERVIDOR -->
<div class="actions">
    <a href="/index.php?controller=<?php echo htmlspecialchars($module); ?>&action=create" class="btn btn-primary">
        ➕ <?php echo htmlspecialchars('Nuevo ' . $singular); ?>
    </a>
</div>

<?php if (!empty($summary)): ?>
    <!-- CLIENTE: Indicadores calculados por el SERVIDOR -->
    <div class="crud-summary">
        <?php foreach ($summary as $label => $value): ?>
            <div class="crud-summary-item">
                <span><?php echo htmlspecialchars($label); ?></span>
                <strong><?php echo htmlspecialchars($value); ?></strong>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- CLIENTE: Tabla con los datos recibidos del SERVIDOR -->
<table class="table">
    <thead>
        <tr>
            <th>ID</th>
            <?php foreach ($columns as $label): ?>
                <th><?php echo htmlspecialchars($label); ?></th>
            <?php endforeach; ?>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)): ?>
            <tr>
                <td colspan="<?php echo htmlspecialchars((string) (count($columns) + 2)); ?>" class="text-center">
                    No hay registros
                </td>
            </tr>
        <?php else: ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $row['id']); ?></td>
                    <?php foreach ($columns as $key => $label): ?>
                        <td>
                            <?php if (is_array($row[$key] ?? null)): ?>
                                <!-- Estado calculado en el SERVIDOR -->
                                <span class="badge badge-<?php echo htmlspecialchars($row[$key]['badge']); ?>">
                                    <?php echo htmlspecialchars($row[$key]['text']); ?>
                                </span>
                            <?php else: ?>
                                <?php echo htmlspecialchars($cellText($row[$key] ?? null, $fields[$key] ?? null)); ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td class="actions-cell">
                        <?php if ($hasShow): ?>
                            <a href="/index.php?controller=<?php echo htmlspecialchars($module); ?>&action=show&id=<?php echo htmlspecialchars((string) $row['id']); ?>"
                               class="btn btn-sm btn-primary">Ver</a>
                        <?php endif; ?>
                        <?php if ($allowEdit): ?>
                            <a href="/index.php?controller=<?php echo htmlspecialchars($module); ?>&action=edit&id=<?php echo htmlspecialchars((string) $row['id']); ?>"
                               class="btn btn-sm btn-secondary">Editar</a>
                        <?php endif; ?>
                        <!-- CLIENTE: Eliminar va por POST con token CSRF (nunca por un enlace GET) -->
                        <form method="POST" action="/index.php?controller=<?php echo htmlspecialchars($module); ?>&action=delete"
                              class="inline-form" onsubmit="return confirm('¿Está seguro de eliminar este registro?');">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                            <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $row['id']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
