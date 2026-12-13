<?php
/**
 * Vista: Crear Plan de Dieta Semanal
 *
 * CLIENTE: Formulario que captura el plan y sus comidas y los envía al SERVIDOR
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Nuevo Plan de Dieta Semanal</h2>

<!-- CLIENTE: Formulario que envía datos al SERVIDOR mediante POST -->
<form method="POST" action="/index.php?controller=diet&action=store" class="form form-wide">
    <?php require __DIR__ . '/_form.php'; ?>

    <div class="form-actions">
        <!-- CLIENTE: Botón que envía datos al SERVIDOR -->
        <button type="submit" class="btn btn-primary">Guardar Plan</button>
        <a href="/index.php?controller=diet&action=index" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
