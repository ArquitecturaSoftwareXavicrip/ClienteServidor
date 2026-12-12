<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../controllers/RoutineController.php';

final class RoutineValidationTest extends TestCase
{
    private const ROUTINE = ['name' => 'Fuerza', 'goal' => 'Ganar masa', 'level' => 'intermedio', 'member_id' => ''];
    private const EXERCISE = ['name' => 'Sentadilla', 'sets' => '3', 'reps' => '10', 'rest_seconds' => '0'];

    public function testAcceptsValidInput(): void
    {
        $this->assertSame([], RoutineController::validateRoutine(self::ROUTINE));
        $this->assertSame([], RoutineController::validateExercise(self::EXERCISE));
    }

    /** @dataProvider invalidRoutines */
    public function testRejectsInvalidRoutine(string $field, $value): void
    {
        $errors = RoutineController::validateRoutine(array_merge(self::ROUTINE, [$field => $value]));
        $this->assertArrayHasKey($field, $errors);
    }

    public function invalidRoutines(): array
    {
        return [
            'nombre vacío' => ['name', '   '],
            'nombre como arreglo' => ['name', ['x']],
            'nombre demasiado largo' => ['name', str_repeat('a', 101)],
            'nivel desconocido' => ['level', 'experto'],
            'miembro no numérico' => ['member_id', '1 OR 1=1'],
        ];
    }

    /** @dataProvider invalidExercises */
    public function testRejectsInvalidExercise(string $field, $value): void
    {
        $errors = RoutineController::validateExercise(array_merge(self::EXERCISE, [$field => $value]));
        $this->assertArrayHasKey($field, $errors);
    }

    public function invalidExercises(): array
    {
        return [
            ['sets', '0'],
            ['reps', '201'],
            ['rest_seconds', '-1'],
            ['sets', '2.5'],
        ];
    }
}
