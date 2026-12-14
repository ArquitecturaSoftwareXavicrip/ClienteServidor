<?php

/**
 * Controlador del catálogo de ejercicios (SERVIDOR)
 */

require_once __DIR__ . '/../models/Exercise.php';
require_once __DIR__ . '/SecureController.php';

class ExerciseController extends SecureController
{
    private $exerciseModel;

    public function __construct()
    {
        parent::__construct();
        $this->exerciseModel = new Exercise();
    }

    public function index()
    {
        $filters = self::readFilters($_GET);
        [$exercises, $total] = $this->exerciseModel->search(...array_values($filters));
        $pages = max(1, (int) ceil($total / Exercise::PER_PAGE));
        require_once __DIR__ . '/../views/exercises/index.php';
    }

    public function show()
    {
        $this->showDetail($this->findExercise($_GET['id'] ?? null), []);
    }

    public function create()
    {
        $this->showForm([], []);
    }

    public function store()
    {
        $this->requireValidPost();
        $old = array_filter($_POST, 'is_string');
        $errors = self::validate($old);

        if (!$errors) {
            try {
                $id = $this->exerciseModel->create(
                    trim($old['name']),
                    $old['muscle'],
                    ($old['equipment'] ?? '') ?: null,
                    trim($old['instructions'] ?? '') ?: null
                );
                $this->redirect('/index.php?controller=exercise&action=show&success=created&id=' . $id);
            } catch (DomainException $e) {
                $errors['name'] = $e->getMessage();
            }
        }
        $this->showForm($old, $errors);
    }

    public function delete()
    {
        $this->requireValidPost();
        $exercise = $this->findExercise($_POST['id'] ?? null);
        try {
            $this->exerciseModel->delete($exercise['id']);
        } catch (DomainException $e) {
            $this->showDetail($exercise, [$e->getMessage()]);
            return;
        }
        $this->redirect('/index.php?controller=exercise&action=index&success=deleted');
    }

    /** Filtros de búsqueda válidos; lo que no esté en las listas se ignora */
    public static function readFilters(array $input)
    {
        $text = is_string($input['q'] ?? null) ? trim($input['q']) : '';
        $muscle = $input['muscle'] ?? '';
        $equipment = $input['equipment'] ?? '';

        return [
            'q' => self::isText($text, 100) ? $text : '',
            'muscle' => is_string($muscle) && isset(Exercise::MUSCLES[$muscle]) ? $muscle : '',
            'equipment' => is_string($equipment) && isset(Exercise::EQUIPMENT[$equipment]) ? $equipment : '',
            'page' => self::toInt($input['page'] ?? 1, 1, 10000) ?? 1,
        ];
    }

    public static function validate(array $input)
    {
        $errors = [];
        if (!self::isText($input['name'] ?? null, 100)) {
            $errors['name'] = 'El nombre es requerido (máximo 100 caracteres)';
        }
        if (!isset(Exercise::MUSCLES[$input['muscle'] ?? ''])) {
            $errors['muscle'] = 'Seleccione un músculo';
        }
        $equipment = $input['equipment'] ?? '';
        if ($equipment !== '' && !isset(Exercise::EQUIPMENT[$equipment])) {
            $errors['equipment'] = 'Equipo no válido';
        }
        return $errors;
    }

    private function findExercise($id)
    {
        $id = self::toInt($id, 1, self::MAX_ID);
        $exercise = $id === null ? false : $this->exerciseModel->getById($id);
        if (!$exercise) {
            $this->redirect('/index.php?controller=exercise&action=index&error=not_found');
        }
        return $exercise;
    }

    private function showForm(array $old, array $errors)
    {
        require_once __DIR__ . '/../views/exercises/form.php';
    }

    private function showDetail(array $exercise, array $errors)
    {
        require_once __DIR__ . '/../views/exercises/show.php';
    }
}
