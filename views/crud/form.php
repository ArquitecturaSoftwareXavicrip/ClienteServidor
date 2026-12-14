<?php
/**
 * Vista genérica: formulario de creación/edición de un módulo CRUD
 *
 * CLIENTE: Captura los datos y los envía por POST al SERVIDOR.
 * No valida reglas de negocio: el SERVIDOR valida y devuelve los errores.
 * Variables del SERVIDOR (BaseCrudController): $module, $title, $singular, $fields,
 * $formAction, $form, $errors, $id, $options, $csrfToken
 */

require_once __DIR__ . '/../layouts/header.php';
$isEdit = $formAction === 'update';
?>

<h2><?php echo htmlspecialchars(($isEdit ? 'Editar ' : 'Nuevo ') . $singular); ?></h2>

<!-- CLIENTE: Formulario que envía los datos al SERVIDOR mediante POST -->
<form method="POST" action="/index.php?controller=<?php echo htmlspecialchars($module); ?>&action=<?php echo htmlspecialchars($formAction); ?>"
      class="form form-wide">
    <!-- CLIENTE: Token CSRF generado por el SERVIDOR -->
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $id); ?>">
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">Revise los campos marcados: el servidor rechazó los datos.</div>
    <?php endif; ?>

    <div class="form-row">
        <?php foreach ($fields as $name => $field): ?>
            <?php
            $value = $form[$name] ?? '';
            $hasError = isset($errors[$name]);
            $label = $field['label'] . (!empty($field['required']) ? ' *' : '');
            ?>
            <div class="form-group<?php echo htmlspecialchars($field['type'] === 'textarea' ? ' form-group-wide' : ''); ?>">
                <label for="<?php echo htmlspecialchars($name); ?>"><?php echo htmlspecialchars($label); ?></label>

                <?php if ($field['type'] === 'select' || $field['type'] === 'member'): ?>
                    <select id="<?php echo htmlspecialchars($name); ?>" name="<?php echo htmlspecialchars($name); ?>"
                            class="<?php echo htmlspecialchars($hasError ? 'error' : ''); ?>">
                        <option value="">Seleccione...</option>
                        <?php foreach ($options[$name] as $key => $text): ?>
                            <option value="<?php echo htmlspecialchars((string) $key); ?>"
                                    <?php echo htmlspecialchars((string) $key === $value ? 'selected' : ''); ?>>
                                <?php echo htmlspecialchars($text); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                <?php elseif ($field['type'] === 'textarea'): ?>
                    <textarea id="<?php echo htmlspecialchars($name); ?>" name="<?php echo htmlspecialchars($name); ?>" rows="3"
                              class="<?php echo htmlspecialchars($hasError ? 'error' : ''); ?>"><?php echo htmlspecialchars($value); ?></textarea>

                <?php elseif ($field['type'] === 'bool'): ?>
                    <input type="checkbox" id="<?php echo htmlspecialchars($name); ?>" name="<?php echo htmlspecialchars($name); ?>"
                           value="1" <?php echo htmlspecialchars($value === '1' ? 'checked' : ''); ?>>

                <?php else: ?>
                    <?php
                    $inputType = ['date' => 'date', 'int' => 'number', 'decimal' => 'text'][$field['type']] ?? 'text';
                    ?>
                    <input type="<?php echo htmlspecialchars($inputType); ?>" id="<?php echo htmlspecialchars($name); ?>"
                           name="<?php echo htmlspecialchars($name); ?>" value="<?php echo htmlspecialchars($value); ?>"
                           class="<?php echo htmlspecialchars($hasError ? 'error' : ''); ?>">
                <?php endif; ?>

                <?php if (!empty($field['help'])): ?>
                    <small class="help-text"><?php echo htmlspecialchars($field['help']); ?></small>
                <?php endif; ?>
                <?php if ($hasError): ?>
                    <span class="error-message"><?php echo htmlspecialchars($errors[$name]); ?></span>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="form-actions">
        <!-- CLIENTE: Envía los datos al SERVIDOR -->
        <button type="submit" class="btn btn-primary"><?php echo htmlspecialchars($isEdit ? 'Actualizar' : 'Guardar'); ?></button>
        <a href="/index.php?controller=<?php echo htmlspecialchars($module); ?>&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
