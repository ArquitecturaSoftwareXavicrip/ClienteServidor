<?php

/**
 * Modelo del catálogo de ejercicios (SERVIDOR)
 */

require_once __DIR__ . '/../config/database.php';

class Exercise
{
    public const PER_PAGE = 12;

    // Fotos de free-exercise-db (Unlicense), fijadas a un commit: las pide el CLIENTE
    private const IMAGE_BASE = 'https://raw.githubusercontent.com/yuhonas/free-exercise-db/'
        . 'c8b21064cd8f2f36263125e21edb98eab00286b6/exercises/';

    public const MUSCLES = [
        'chest' => 'Pecho', 'lats' => 'Dorsales', 'middle back' => 'Espalda media', 'lower back' => 'Espalda baja',
        'traps' => 'Trapecio', 'shoulders' => 'Hombros', 'biceps' => 'Bíceps', 'triceps' => 'Tríceps',
        'forearms' => 'Antebrazos', 'abdominals' => 'Abdominales', 'quadriceps' => 'Cuádriceps',
        'hamstrings' => 'Isquiotibiales', 'glutes' => 'Glúteos', 'calves' => 'Pantorrillas',
        'abductors' => 'Abductores', 'adductors' => 'Aductores', 'neck' => 'Cuello',
    ];

    public const EQUIPMENT = [
        'body only' => 'Peso corporal', 'barbell' => 'Barra', 'dumbbell' => 'Mancuerna', 'cable' => 'Polea',
        'machine' => 'Máquina', 'kettlebells' => 'Pesa rusa', 'bands' => 'Bandas', 'e-z curl bar' => 'Barra Z',
        'medicine ball' => 'Balón medicinal', 'exercise ball' => 'Balón suizo', 'foam roll' => 'Rodillo',
        'other' => 'Otro',
    ];

    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public static function imageUrl($path)
    {
        return $path ? self::IMAGE_BASE . str_replace('%2F', '/', rawurlencode($path)) : null;
    }

    /**
     * @return array{0: array, 1: int} ejercicios de la página y total de coincidencias
     */
    public function search($text = '', $muscle = '', $equipment = '', $page = 1)
    {
        $where = [];
        $params = [];
        if ($text !== '') {
            // strpos en lugar de LIKE: los comodines que escriba el CLIENTE son texto normal.
            // Sin distinguir tildes, y también por el nombre original en inglés
            $fold = "translate(lower(%s), 'áéíóúüÁÉÍÓÚÜ', 'aeiouuaeiouu')";
            $where[] = '(strpos(' . sprintf($fold, 'name') . ', ' . sprintf($fold, ':text') . ') > 0'
                . ' OR strpos(lower(original_name), lower(:original)) > 0)';
            $params['text'] = $text;
            $params['original'] = $text;
        }
        if ($muscle !== '') {
            $where[] = 'muscle = :muscle';
            $params['muscle'] = $muscle;
        }
        if ($equipment !== '') {
            $where[] = 'equipment = :equipment';
            $params['equipment'] = $equipment;
        }
        $filter = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare('SELECT COUNT(*) FROM exercises' . $filter);
        $count->execute($params);

        $offset = (max(1, (int) $page) - 1) * self::PER_PAGE;
        $stmt = $this->db->prepare(
            'SELECT * FROM exercises' . $filter . ' ORDER BY name LIMIT ' . self::PER_PAGE . ' OFFSET ' . $offset
        );
        $stmt->execute($params);

        return [$stmt->fetchAll(), (int) $count->fetchColumn()];
    }

    public function getById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM exercises WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create($name, $muscle, $equipment, $instructions)
    {
        $stmt = $this->db->prepare(
            'INSERT INTO exercises (name, muscle, equipment, instructions)
             VALUES (:name, :muscle, :equipment, :instructions) RETURNING id'
        );
        try {
            $stmt->execute(compact('name', 'muscle', 'equipment', 'instructions'));
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new DomainException('Ya existe un ejercicio con ese nombre');
            }
            throw $e;
        }
        return (int) $stmt->fetchColumn();
    }

    public function delete($id)
    {
        $stmt = $this->db->prepare('DELETE FROM exercises WHERE id = :id');
        try {
            $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23503') {
                throw new DomainException('No se puede eliminar: el ejercicio está en una rutina o en un registro');
            }
            throw $e;
        }
    }
}
