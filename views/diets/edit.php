<?php
/**
 * Vista: Editar Plan de Dieta Semanal
 *
 * CLIENTE: Formulario que muestra datos del SERVIDOR y permite editarlos
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Editar Plan de Dieta Semanal</h2>

<!-- CLIENTE: Formulario que envía datos actualizados al SERVIDOR -->
<form method="POST" action="/index.php?controller=diet&action=update" class="form form-wide">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string) $form['id']); ?>">
    <?php require __DIR__ . '/_form.php'; ?>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Actualizar Plan</button>
        <a href="/index.php?controller=diet&action=show&id=<?php echo htmlspecialchars((string) $form['id']); ?>"
           class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
