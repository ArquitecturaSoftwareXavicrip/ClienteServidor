<?php
/**
 * Vista: Catálogo de ejercicios (CLIENTE)
 */

require_once __DIR__ . '/../layouts/header.php';
$pageUrl = '/index.php?' . http_build_query(['controller' => 'exercise', 'action' => 'index'] + array_diff_key($filters, ['page' => 0]));
?>

<h2>Catálogo de ejercicios</h2>

<div class="actions">
    <a href="/index.php?controller=exercise&action=create" class="btn btn-primary">➕ Nuevo ejercicio</a>
</div>

<form method="GET" action="/index.php" class="filters">
    <input type="hidden" name="controller" value="exercise">
    <input type="hidden" name="action" value="index">
    <?php require __DIR__ . '/filters.php'; ?>
</form>

<p><?php echo htmlspecialchars($total . ' ejercicios · página ' . $filters['page'] . ' de ' . $pages); ?></p>

<div class="cards">
    <?php foreach ($exercises as $exercise): ?>
        <a class="card" href="/index.php?controller=exercise&action=show&id=<?php echo htmlspecialchars($exercise['id']); ?>">
            <?php if ($exercise['image_1']): ?>
                <img loading="lazy" src="<?php echo htmlspecialchars(Exercise::imageUrl($exercise['image_1'])); ?>"
                     alt="<?php echo htmlspecialchars($exercise['name']); ?>">
            <?php endif; ?>
            <strong><?php echo htmlspecialchars($exercise['name']); ?></strong>
            <span><?php echo htmlspecialchars(Exercise::MUSCLES[$exercise['muscle']] . ' · ' . (Exercise::EQUIPMENT[$exercise['equipment']] ?? 'Sin equipo indicado')); ?></span>
        </a>
    <?php endforeach; ?>
</div>

<div class="actions">
    <?php if ($filters['page'] > 1): ?>
        <a class="btn btn-secondary" href="<?php echo htmlspecialchars($pageUrl . '&page=' . ($filters['page'] - 1)); ?>">Anterior</a>
    <?php endif; ?>
    <?php if ($filters['page'] < $pages): ?>
        <a class="btn btn-secondary" href="<?php echo htmlspecialchars($pageUrl . '&page=' . ($filters['page'] + 1)); ?>">Siguiente</a>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
