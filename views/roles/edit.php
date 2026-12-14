<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<!-- CLIENTE: Formulario de edición de un rol existente -->
<div class="page-header">
    <h2>Editar Rol</h2>
    <a href="/index.php?controller=role&amp;action=index" class="btn btn-secondary">Volver a Roles</a>
</div>

<div class="form-container">
    <form method="POST"
          action="/index.php?controller=role&amp;action=update&amp;id=<?php echo htmlspecialchars((string) $role['id'], ENT_QUOTES, 'UTF-8'); ?>"
          class="form"
          novalidate>
        <div class="form-row">
            <div class="form-group">
                <label for="name">Nombre del Rol *</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="<?php echo htmlspecialchars((string) ($old['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                    required
                    maxlength="80"
                    <?php if (!empty($isAdminRole)): ?>readonly<?php endif; ?>
                >
                <?php if (!empty($errors['name'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['name'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="status">Estado *</label>
                <select id="status" name="status" required>
                    <?php foreach (Role::STATUSES as $statusKey => $statusLabel): ?>
                        <option value="<?php echo htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (($old['status'] ?? 'active') === $statusKey): ?>selected<?php endif; ?>>
                            <?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['status'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['status'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="description">Descripción</label>
            <textarea id="description" name="description" rows="3" maxlength="500"><?php echo htmlspecialchars((string) ($old['description'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></textarea>
            <?php if (!empty($errors['description'])): ?>
                <span class="error-message"><?php echo htmlspecialchars((string) $errors['description'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label>Módulos Permitidos <?php if (!empty($isAdminRole)): ?>(Acceso completo protegido)<?php else: ?>*<?php endif; ?></label>
            <div class="permissions-grid">
                <?php foreach ($availableModules as $moduleKey => $moduleLabel): ?>
                    <label class="permission-item">
                        <input
                            type="checkbox"
                            name="permissions[]"
                            value="<?php echo htmlspecialchars($moduleKey, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if (in_array($moduleKey, (array) ($old['permissions'] ?? []), true)): ?>checked<?php endif; ?>
                            <?php if (!empty($isAdminRole)): ?>disabled<?php endif; ?>
                        >
                        <span><?php echo htmlspecialchars($moduleLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (!empty($errors['permissions'])): ?>
                <span class="error-message"><?php echo htmlspecialchars((string) $errors['permissions'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Actualizar Rol</button>
            <a href="/index.php?controller=role&amp;action=index" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
