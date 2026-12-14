<?php
/**
 * Controlador de Pagos (SERVIDOR)
 *
 * El SERVIDOR es la autoridad del monto (CS-005): el CLIENTE solo elige el tipo de
 * membresía y el monto se toma de membership_types.price en la base de datos.
 * Las modificaciones llegan por POST con token CSRF (CS-002).
 */

require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Member.php';
require_once __DIR__ . '/SecureController.php';

class PaymentController extends SecureController
{
    public const METHODS = ['cash' => 'Efectivo', 'card' => 'Tarjeta', 'transfer' => 'Transferencia'];

    private $paymentModel;
    private $memberModel;

    public function __construct()
    {
        parent::__construct();
        $this->paymentModel = new Payment();
        $this->memberModel = new Member();
    }

    /** GET: lista de pagos */
    public function index()
    {
        $payments = $this->paymentModel->getAll();
        require_once __DIR__ . '/../views/payments/index.php';
    }

    /** GET: formulario de registro */
    public function create()
    {
        $this->showForm([], []);
    }

    /** POST + CSRF: registra un pago con el precio oficial del tipo de membresía */
    public function store()
    {
        $this->requireValidPost();
        [$data, $errors] = self::validatePayment($_POST);
        if (!$errors) {
            try {
                $this->paymentModel->create($data);
                header('Location: /index.php?controller=payment&action=index&success=created');
                exit;
            } catch (DomainException $e) {
                $errors['membership_type_id'] = $e->getMessage();
            }
        }
        $this->showForm(array_filter($_POST, 'is_scalar'), $errors);
    }

    /**
     * Valida en el SERVIDOR (estática para probarla sin base). Un campo "amount" enviado
     * por el CLIENTE se ignora: el monto lo decide el SERVIDOR.
     *
     * @return array{0: array|null, 1: array}
     */
    public static function validatePayment(array $input)
    {
        $errors = [];
        if (self::toInt($input['member_id'] ?? null, 1, self::MAX_ID) === null) {
            $errors['member_id'] = 'Debe seleccionar un miembro';
        }
        if (self::toInt($input['membership_type_id'] ?? null, 1, self::MAX_ID) === null) {
            $errors['membership_type_id'] = 'Debe seleccionar un tipo de membresía';
        }
        if (!self::isDate($input['payment_date'] ?? null)) {
            $errors['payment_date'] = 'La fecha de pago no es válida';
        }
        if (!is_string($input['payment_method'] ?? null) || !isset(self::METHODS[$input['payment_method']])) {
            $errors['payment_method'] = 'Seleccione un método de pago válido';
        }
        $notes = self::optionalText($input['notes'] ?? null, 500);
        if ($notes === false) {
            $errors['notes'] = 'Las notas admiten hasta 500 caracteres';
        }
        if ($errors) {
            return [null, $errors];
        }
        return [[
            'member_id' => (int) $input['member_id'],
            'membership_type_id' => (int) $input['membership_type_id'],
            'payment_date' => $input['payment_date'],
            'payment_method' => $input['payment_method'],
            'notes' => $notes,
        ], []];
    }

    private function showForm(array $old, array $errors)
    {
        $members = $this->memberModel->getAll();
        $membershipTypes = $this->paymentModel->getMembershipTypes();
        require_once __DIR__ . '/../views/payments/create.php';
    }
}
