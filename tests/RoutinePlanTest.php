<?php

require_once __DIR__ . '/DatabaseTestCase.php';
require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../models/Exercise.php';

final class RoutinePlanTest extends DatabaseTestCase
{
    private const MONDAY = 1;

    /** @return int[] ids de ejercicio del día, en orden */
    private function monday(Routine $model): array
    {
        return array_map('intval', array_column($model->getPlan(1)[self::MONDAY], 'exercise_id'));
    }

    public function testExampleRoutineIsSeeded(): void
    {
        $plan = (new Routine())->getPlan(1);
        $this->assertSame([1, 4], array_keys($plan));
        $this->assertCount(2, $plan[self::MONDAY]);
    }

    public function testNewExerciseGoesLastAndMovesUp(): void
    {
        $model = new Routine();
        $model->addExercise(1, 1, self::MONDAY, 3, 10, 60);
        $before = $this->monday($model);
        $this->assertSame(1, end($before));

        $rows = $model->getPlan(1)[self::MONDAY];
        $model->moveUp(1, end($rows)['id']);
        $this->assertSame([$before[0], 1, $before[1]], $this->monday($model));
    }

    public function testSameExerciseTwiceInADayIsRejected(): void
    {
        $model = new Routine();
        $model->addExercise(1, 1, self::MONDAY, 3, 10, 60);
        $this->expectException(DomainException::class);
        $model->addExercise(1, 1, self::MONDAY, 3, 10, 60);
    }

    public function testExerciseInUseCannotBeDeleted(): void
    {
        $inUse = (int) $this->scalar('SELECT exercise_id FROM routine_exercises LIMIT 1');
        $this->expectException(DomainException::class);
        (new Exercise())->delete($inUse);
    }
}
