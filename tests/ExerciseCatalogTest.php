<?php

require_once __DIR__ . '/DatabaseTestCase.php';
require_once __DIR__ . '/../controllers/ExerciseController.php';

final class ExerciseCatalogTest extends DatabaseTestCase
{
    public function testLoadingTwiceDoesNotDuplicate(): void
    {
        $this->loadSql('exercises_seed.sql');
        $this->assertSame(880, (int) $this->scalar('SELECT COUNT(*) FROM exercises'));
    }

    public function testSearchCombinesFilters(): void
    {
        [$found, $total] = (new Exercise())->search('', 'chest', 'dumbbell');
        $this->assertGreaterThan(0, $total);
        $this->assertLessThanOrEqual(Exercise::PER_PAGE, count($found));
        foreach ($found as $exercise) {
            $this->assertSame(['chest', 'dumbbell'], [$exercise['muscle'], $exercise['equipment']]);
        }
    }

    public function testWildcardsAreLiteralText(): void
    {
        $this->assertSame(0, (new Exercise())->search('%%%')[1]);
    }

    public function testNameIsUniqueIgnoringCase(): void
    {
        $this->expectException(DomainException::class);
        (new Exercise())->create('sentadilla CON barra', 'quadriceps', null, null);
    }

    public function testSearchInSpanishWithoutAccentsOrInEnglish(): void
    {
        $model = new Exercise();
        $this->assertGreaterThan(0, $model->search('biceps')[1]);
        $this->assertSame($model->search('biceps')[1], $model->search('BÍCEPS')[1]);
        $names = array_column($model->search('romanian deadlift')[0], 'name');
        $this->assertContains('Peso muerto rumano', $names);
    }

    public function testPhotoUrlIsPinnedAndEncoded(): void
    {
        $url = Exercise::imageUrl('A b/0.jpg');
        $this->assertStringContainsString('/c8b21064cd8f2f36263125e21edb98eab00286b6/exercises/A%20b/0.jpg', $url);
        $this->assertNull(Exercise::imageUrl(null));
    }

    public function testUnknownFiltersAreIgnored(): void
    {
        $filters = ExerciseController::readFilters(['q' => ['x'], 'muscle' => "x' OR 1=1", 'page' => '-3']);
        $this->assertSame(['q' => '', 'muscle' => '', 'equipment' => '', 'page' => 1], $filters);
    }
}
