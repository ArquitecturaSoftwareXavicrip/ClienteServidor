<?php
/**
 * Vista: Detalle de Rutina y Ejercicios
 *
 * CLIENTE: Presenta la ficha de la rutina y sus ejercicios ordenados recibidos del SERVIDOR.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Detalle de Rutina: <?php echo htmlspecialchars((string) $routine['name'], ENT_QUOTES, 'UTF-8'); ?></h2>

<div class="actions-inline">
    <a href="/index.php?controller=routine&action=index" class="btn btn-secondary">⬅️ Volver a Rutinas</a>
    <a href="/index.php?controller=routine&action=createExercise&routine_id=<?php echo htmlspecialchars((string) $routine['id'], ENT_QUOTES, 'UTF-8'); ?>"
       class="btn btn-primary">➕ Agregar Ejercicio</a>
    <a href="/index.php?controller=routine&action=edit&id=<?php echo htmlspecialchars((string) $routine['id'], ENT_QUOTES, 'UTF-8'); ?>"
       class="btn btn-secondary">Editar Rutina</a>
    <a href="/index.php?controller=routine&action=delete&id=<?php echo htmlspecialchars((string) $routine['id'], ENT_QUOTES, 'UTF-8'); ?>"
       class="btn btn-danger"
       onclick="return confirm('¿Está seguro de eliminar esta rutina y todos sus ejercicios asociados?')">Eliminar Rutina</a>
</div>

<section class="routine-summary">
    <h3>Información General</h3>
    <div class="detail-grid">
        <div class="detail-item">
            <strong>Objetivo</strong>
            <span><?php echo htmlspecialchars((string) $routine['goal'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="detail-item">
            <strong>Nivel de dificultad</strong>
            <span><?php echo htmlspecialchars((string) $routine['difficulty'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="detail-item">
            <strong>Duración estimada</strong>
            <span><?php echo htmlspecialchars((string) $routine['duration_minutes'] . ' minutos', ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="detail-item">
            <strong>Frecuencia semanal</strong>
            <span><?php echo htmlspecialchars((string) $routine['frequency'], ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
        <div class="detail-item">
            <strong>Miembro asignado</strong>
            <span>
                <?php if (!empty($routine['member_name'])): ?>
                    <?php echo htmlspecialchars((string) $routine['member_name'], ENT_QUOTES, 'UTF-8'); ?>
                <?php else: ?>
                    General
                <?php endif; ?>
            </span>
        </div>
        <div class="detail-item">
            <strong>Estado</strong>
            <span class="badge <?php if (($routine['status'] ?? '') === 'active'): ?>badge-success<?php else: ?>badge-warning<?php endif; ?>">
                <?php echo htmlspecialchars(Routine::STATUSES[$routine['status']] ?? (string) $routine['status'], ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </div>
        <div class="detail-item">
            <strong>Total de ejercicios</strong>
            <span><?php echo htmlspecialchars((string) count($exercises), ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    </div>

    <?php if (!empty($routine['description'])): ?>
        <div class="detail-item" style="margin-top: 1rem;">
            <strong>Descripción</strong>
            <p><?php echo nl2br(htmlspecialchars((string) $routine['description'], ENT_QUOTES, 'UTF-8')); ?></p>
        </div>
    <?php endif; ?>
</section>

<h3>Ejercicios de la Rutina</h3>

<?php if (empty($exercises)): ?>
    <div class="empty-state">
        <p>Esta rutina aún no tiene ejercicios registrados (0 ejercicios).</p>
        <a href="/index.php?controller=routine&action=createExercise&routine_id=<?php echo htmlspecialchars((string) $routine['id'], ENT_QUOTES, 'UTF-8'); ?>"
           class="btn btn-primary">➕ Agregar primer ejercicio</a>
    </div>
<?php else: ?>
    <table class="table">
        <thead>
            <tr>
                <th>Orden</th>
                <th>Ejercicio</th>
                <th>Grupo Muscular</th>
                <th>Series</th>
                <th>Repeticiones / Tiempo</th>
                <th>Descanso</th>
                <th>Notas Técnicas</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($exercises as $exercise): ?>
                <tr>
                    <td><?php echo htmlspecialchars((string) $exercise['exercise_order'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $exercise['name'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $exercise['muscle_group'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $exercise['sets'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars((string) $exercise['reps'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>
                        <?php if ($exercise['rest_seconds'] !== null && $exercise['rest_seconds'] !== ''): ?>
                            <?php echo htmlspecialchars((string) $exercise['rest_seconds'] . ' seg', ENT_QUOTES, 'UTF-8'); ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($exercise['notes'])): ?>
                            <?php echo nl2br(htmlspecialchars((string) $exercise['notes'], ENT_QUOTES, 'UTF-8')); ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                    <td class="actions-cell">
                        <a href="/index.php?controller=routine&action=editExercise&id=<?php echo htmlspecialchars((string) $exercise['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-secondary">Editar</a>
                        <a href="/index.php?controller=routine&action=deleteExercise&id=<?php echo htmlspecialchars((string) $exercise['id'], ENT_QUOTES, 'UTF-8'); ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('¿Está seguro de eliminar este ejercicio?')">Eliminar</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
