<?php

require_once __DIR__ . '/DatabaseTestCase.php';
require_once __DIR__ . '/../controllers/WorkoutController.php';

final class WorkoutTest extends DatabaseTestCase
{
    private const TODAY = '2027-01-14';

    /** @var Workout */
    private $model;

    protected function setUp(): void
    {
        parent::setUp();
        (new Assignment())->assign(1, [1], '2027-01-04', '2027-01-31');
        $this->model = new Workout();
    }

    private function entry(float $weight = 60): array
    {
        $id = (int) $this->scalar('SELECT exercise_id FROM routine_exercises ORDER BY day, position LIMIT 1');
        return ['exercise_id' => $id, 'sets' => 3, 'reps' => 10, 'weight' => $weight];
    }

    public function testAdherenceCountsOnlyPlannedDates(): void
    {
        // Lunes y jueves del 4 al 14: 4 fechas. 3 registradas y un martes que no suma
        $dates = ['2027-01-04', '2027-01-07', '2027-01-11', '2027-01-12'];
        $this->assertSame(75, Workout::adherence('2027-01-04', '2027-01-31', [1, 4], $dates, self::TODAY));
        $this->assertNull(Workout::adherence('2027-02-01', '2027-02-28', [1], [], self::TODAY));
    }

    public function testRecordIsTheHeaviestAndItsDate(): void
    {
        $this->model->record(1, '2027-01-04', [$this->entry(60)], self::TODAY);
        $this->model->record(1, '2027-01-11', [$this->entry(70)], self::TODAY);

        $record = $this->model->records(1)[0];
        $this->assertSame([70.0, '2027-01-11'], [(float) $record['weight'], $record['workout_date']]);
        $this->assertCount(2, $this->model->history(1));
    }

    /** @dataProvider rejectedDates */
    public function testRejectsDate(string $date): void
    {
        $this->model->record(1, '2027-01-04', [$this->entry()], self::TODAY);
        $this->expectException(DomainException::class);
        $this->model->record(1, $date, [$this->entry()], self::TODAY);
    }

    public function rejectedDates(): array
    {
        return ['repetida' => ['2027-01-04'], 'futura' => ['2027-01-18'], 'fuera de la asignación' => ['2027-01-01']];
    }

    public function testForeignExerciseLeavesNothingSaved(): void
    {
        try {
            $this->model->record(1, '2027-01-04', [$this->entry(), ['exercise_id' => 1] + $this->entry()], self::TODAY);
            $this->fail('Se aceptó un ejercicio ajeno a la rutina');
        } catch (DomainException $e) {
            $this->assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM workouts'));
        }
    }

    public function testChangingTheRoutineKeepsHistoryAndRecordsCanBeDeleted(): void
    {
        $this->model->record(1, '2027-01-04', [$this->entry()], self::TODAY);
        $this->db->exec('DELETE FROM routine_exercises');
        $history = $this->model->history(1);
        $this->assertCount(1, $history);

        $this->model->delete(2, $history[0]['workout_id']);
        $this->assertCount(1, $this->model->history(1), 'Otro miembro no puede borrarlo');
        $this->model->delete(1, $history[0]['workout_id']);
        $this->assertCount(0, $this->model->history(1));
    }

    public function testFormRows(): void
    {
        [$entries, $errors] = WorkoutController::readEntries(
            [5 => ['sets' => '', 'reps' => '10', 'weight' => '0'], 6 => ['sets' => '3', 'reps' => '8', 'weight' => '22.5']]
        );
        $this->assertSame([[], [6]], [$errors, array_column($entries, 'exercise_id')]);
        $this->assertNotEmpty(WorkoutController::readEntries([6 => ['sets' => '3', 'reps' => '8', 'weight' => '501']])[1]);
    }
}
