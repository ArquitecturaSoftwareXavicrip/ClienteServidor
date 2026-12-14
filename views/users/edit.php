<?php require_once __DIR__ . '/../layouts/header.php'; ?>

<!-- CLIENTE: Formulario de edición de usuario existente -->
<div class="page-header">
    <h2>Editar Usuario</h2>
    <a href="/index.php?controller=user&amp;action=index" class="btn btn-secondary">Volver a Usuarios</a>
</div>

<div class="form-container">
    <form method="POST"
          action="/index.php?controller=user&amp;action=update&amp;id=<?php echo htmlspecialchars((string) $user['id'], ENT_QUOTES, 'UTF-8'); ?>"
          class="form"
          novalidate>
        <div class="form-group">
            <label for="name">Nombre Completo *</label>
            <input
                type="text"
                id="name"
                name="name"
                value="<?php echo htmlspecialchars((string) ($old['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                required
                maxlength="100"
            >
            <?php if (!empty($errors['name'])): ?>
                <span class="error-message"><?php echo htmlspecialchars((string) $errors['name'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">Correo Electrónico *</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?php echo htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                required
                maxlength="120"
            >
            <?php if (!empty($errors['email'])): ?>
                <span class="error-message"><?php echo htmlspecialchars((string) $errors['email'], ENT_QUOTES, 'UTF-8'); ?></span>
            <?php endif; ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="role_id">Rol Asignado *</label>
                <select id="role_id" name="role_id" required>
                    <option value="">Seleccione un rol...</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?php echo htmlspecialchars((string) $role['id'], ENT_QUOTES, 'UTF-8'); ?>"
                            <?php if ((string) ($old['role_id'] ?? '') === (string) $role['id']): ?>selected<?php endif; ?>>
                            <?php echo htmlspecialchars((string) $role['name'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($errors['role_id'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['role_id'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="status">Estado *</label>
                <select id="status" name="status" required>
                    <?php foreach (User::STATUSES as $statusKey => $statusLabel): ?>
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

        <div class="form-row">
            <div class="form-group">
                <label for="password">Nueva Contraseña (opcional, mínimo 8 caracteres)</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    value=""
                    minlength="8"
                    placeholder="Dejar en blanco para mantener la actual"
                >
                <?php if (!empty($errors['password'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['password'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirmar Nueva Contraseña</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    value=""
                    minlength="8"
                >
                <?php if (!empty($errors['password_confirmation'])): ?>
                    <span class="error-message"><?php echo htmlspecialchars((string) $errors['password_confirmation'], ENT_QUOTES, 'UTF-8'); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Actualizar Usuario</button>
            <a href="/index.php?controller=user&amp;action=index" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
