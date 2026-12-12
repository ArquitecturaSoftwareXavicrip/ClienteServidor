<?php

/**
 * Genera exercises_seed.sql a partir de data/exercises.json.
 * Uso: php database/build_exercises_sql.php
 */

$exercises = json_decode(file_get_contents(__DIR__ . '/data/exercises.json'), true, 512, JSON_THROW_ON_ERROR);

$quote = function ($value) {
    return $value === null ? 'NULL' : "'" . str_replace("'", "''", $value) . "'";
};

$rows = [];
foreach ($exercises as $exercise) {
    $rows[] = '(' . implode(', ', array_map($quote, [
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
    . "INSERT INTO exercises (name, muscle, equipment, instructions, image_1, image_2) VALUES\n"
    . implode(",\n", $rows)
    . "\nON CONFLICT ((lower(name))) DO NOTHING;\n"
);
