<?php
/**
 * Fragmento: campos de búsqueda del catálogo (usa $filters)
 */
?>
<input type="search" name="q" placeholder="Buscar por nombre (en inglés)" aria-label="Nombre"
       value="<?php echo htmlspecialchars($filters['q']); ?>">
<select name="muscle" aria-label="Músculo">
    <option value="">Todos los músculos</option>
    <?php foreach (Exercise::MUSCLES as $key => $label): ?>
        <option value="<?php echo htmlspecialchars($key); ?>" <?php echo htmlspecialchars($filters['muscle'] === $key ? 'selected' : ''); ?>><?php echo htmlspecialchars($label); ?></option>
    <?php endforeach; ?>
</select>
<select name="equipment" aria-label="Equipo">
    <option value="">Todo el equipo</option>
    <?php foreach (Exercise::EQUIPMENT as $key => $label): ?>
        <option value="<?php echo htmlspecialchars($key); ?>" <?php echo htmlspecialchars($filters['equipment'] === $key ? 'selected' : ''); ?>><?php echo htmlspecialchars($label); ?></option>
    <?php endforeach; ?>
</select>
<button type="submit" class="btn btn-primary">Buscar</button>
