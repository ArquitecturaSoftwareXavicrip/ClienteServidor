<?php
/**
 * Vista: Ficha de un ejercicio (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2><?php echo htmlspecialchars($exercise['name']); ?></h2>
<p><?php echo htmlspecialchars(Exercise::MUSCLES[$exercise['muscle']] . ' · ' . (Exercise::EQUIPMENT[$exercise['equipment']] ?? 'Sin equipo indicado')); ?></p>

<?php if ($exercise['original_name']): ?>
    <p class="muted"><?php echo htmlspecialchars('En inglés: ' . $exercise['original_name']); ?></p>
<?php endif; ?>

<?php foreach ($errors as $error): ?>
    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
<?php endforeach; ?>

<div class="photos">
    <?php foreach (['image_1' => 'posición inicial', 'image_2' => 'posición final'] as $field => $label): ?>
        <?php if ($exercise[$field]): ?>
            <img src="<?php echo htmlspecialchars(Exercise::imageUrl($exercise[$field])); ?>"
                 alt="<?php echo htmlspecialchars($exercise['name'] . ': ' . $label); ?>">
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<ol class="steps">
    <?php foreach (array_filter(explode("\n", (string) $exercise['instructions'])) as $step): ?>
        <li><?php echo htmlspecialchars($step); ?></li>
    <?php endforeach; ?>
</ol>

<form method="POST" action="/index.php?controller=exercise&action=delete" class="actions"
      onsubmit="return confirm('¿Está seguro de eliminar este ejercicio?')">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars(SecureController::csrf()); ?>">
    <input type="hidden" name="id" value="<?php echo htmlspecialchars($exercise['id']); ?>">
    <a href="/index.php?controller=exercise&action=index" class="btn btn-secondary">Volver</a>
    <button type="submit" class="btn btn-danger">Eliminar</button>
</form>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
