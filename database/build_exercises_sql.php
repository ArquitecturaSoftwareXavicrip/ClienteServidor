<?php

/**
 * Genera exercises_seed.sql a partir de data/exercises.json.
 * Uso: php database/build_exercises_sql.php
 */

$exercises = json_decode(file_get_contents(__DIR__ . '/data/exercises.json'), true, 512, JSON_THROW_ON_ERROR);

// Nombres en español por id; el original en inglés se guarda para buscar en ambos idiomas
$spanish = json_decode(file_get_contents(__DIR__ . '/data/names_es.json'), true, 512, JSON_THROW_ON_ERROR);

$quote = function ($value) {
    return $value === null ? 'NULL' : "'" . str_replace("'", "''", $value) . "'";
};

$rows = [];
foreach ($exercises as $exercise) {
    $rows[] = '(' . implode(', ', array_map($quote, [
        $spanish[$exercise['id']],
        $exercise['name'],
        $exercise['primaryMuscles'][0],
        $exercise['equipment'],
        implode("\n", $exercise['instructions']),
        $exercise['images'][0] ?? null,
        $exercise['images'][1] ?? null,
    ])) . ')';
}

file_put_contents(
    __DIR__ . '/exercises_seed.sql',
    "-- GENERADO por build_exercises_sql.php: no editar a mano\n"
    . "INSERT INTO exercises (name, original_name, muscle, equipment, instructions, image_1, image_2) VALUES\n"
    . implode(",\n", $rows)
    . "\nON CONFLICT ((lower(name))) DO NOTHING;\n"
    . <<<'SQL'

-- Rutina de ejemplo (solo si no hay rutinas)
WITH nueva AS (
    INSERT INTO routines (name, goal, level)
    SELECT 'Cuerpo completo', 'Acondicionamiento general', 'principiante'
    WHERE NOT EXISTS (SELECT 1 FROM routines)
    RETURNING id
)
INSERT INTO routine_exercises (routine_id, exercise_id, day, position, sets, reps, rest_seconds)
SELECT nueva.id, e.id, v.day, v.position, 3, v.reps, 60
FROM nueva
CROSS JOIN (VALUES
    ('Barbell Squat', 1, 1, 12),
    ('Barbell Bench Press - Medium Grip', 1, 2, 10),
    ('Bent Over Barbell Row', 4, 1, 10),
    ('Barbell Deadlift', 4, 2, 8)
) AS v(name, day, position, reps)
JOIN exercises e ON e.original_name = v.name;

SQL
);
