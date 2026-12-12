<?php

require_once __DIR__ . '/DatabaseTestCase.php';
require_once __DIR__ . '/../models/Assignment.php';
require_once __DIR__ . '/../models/Routine.php';
require_once __DIR__ . '/../controllers/AssignmentController.php';

final class AssignmentTest extends DatabaseTestCase
{
    public function testSchemaCanRunTwice(): void
    {
        $this->loadSql('schema.sql');
        $this->assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM routines'));
    }

    public function testOverlappingDatesAreRejectedForEveryone(): void
    {
        $model = new Assignment();
        $model->assign(1, [1], '2027-01-01', '2027-01-31');
        try {
            // El extremo compartido cuenta como cruce; el miembro 2 tampoco debe quedar asignado
            $model->assign(1, [2, 1], '2027-01-31', '2027-02-15');
            $this->fail('Se aceptó un cruce de fechas');
        } catch (DomainException $e) {
            $this->assertSame(1, (int) $this->scalar('SELECT COUNT(*) FROM routine_assignments'));
        }
        $model->assign(1, [1], '2027-02-01', '2027-02-28');
        $this->assertCount(2, $model->getByMember(1));
    }

    public function testInactiveMemberIsRejected(): void
    {
        $this->db->exec("UPDATE members SET status = 'suspended' WHERE id = 1");
        $this->expectException(DomainException::class);
        (new Assignment())->assign(1, [1], '2027-01-01', '2027-01-31');
    }

    public function testRoutineWithoutExercisesIsRejected(): void
    {
        $id = (new Routine())->create(['name' => 'Vacía', 'goal' => 'x', 'level' => 'avanzado']);
        $this->expectException(DomainException::class);
        (new Assignment())->assign($id, [1], '2027-01-01', '2027-01-31');
    }

    public function testAssignedRoutineCannotBeDeleted(): void
    {
        (new Assignment())->assign(1, [1], '2027-01-01', '2027-01-31');
        $this->expectException(DomainException::class);
        (new Routine())->delete(1);
    }

    public function testInvalidInputIsRejected(): void
    {
        $errors = AssignmentController::validate(
            ['member_ids' => ['1 OR 1=1'], 'start_date' => '2027-02-10', 'end_date' => '2027-02-01']
        );
        $this->assertSame(['member_ids', 'dates'], array_keys($errors));
        $this->assertFalse(AssignmentController::isDate('2027-02-30'));
    }
}
