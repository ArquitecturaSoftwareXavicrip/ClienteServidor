<?php
/**
 * Controlador de Pagos
 * 
 * Este controlador maneja las peticiones HTTP del CLIENTE y coordina
 * la comunicación entre la VISTA (cliente) y el MODELO (servidor).
 */

require_once __DIR__ . '/../models/Payment.php';
require_once __DIR__ . '/../models/Member.php';

require_once __DIR__ . '/CsrfProtection.php';

class PaymentController {
    use CsrfProtection;

    private $paymentModel;
    private $memberModel;
    
    public function __construct() {
        $this->paymentModel = new Payment();
        $this->memberModel = new Member();
    }
    
    /**
     * Maneja la petición GET del CLIENTE para listar pagos
     */
    public function index() {
        // SERVIDOR: Obtiene datos de la base de datos
        $payments = $this->paymentModel->getAll();
        
        // SERVIDOR: Genera respuesta HTML para el CLIENTE
        $csrfToken = $this->csrfToken();
        require_once __DIR__ . '/../views/payments/index.php';
    }
    
    /**
     * Maneja la petición GET del CLIENTE para mostrar formulario de creación
     */
    public function create() {
        // SERVIDOR: Obtiene datos necesarios para el formulario
        $members = $this->memberModel->getAll();
        $membershipTypes = $this->paymentModel->getMembershipTypes();
        
        $errors = [];
        $csrfToken = $this->csrfToken();
        require_once __DIR__ . '/../views/payments/create.php';
    }
    
    /**
     * Maneja la petición POST del CLIENTE para crear un nuevo pago
     */
    public function store() {
        // SERVIDOR: solo POST con token CSRF válido
        $this->requireValidPost('payment');

        // SERVIDOR: Valida datos recibidos del CLIENTE
        $errors = $this->validate($_POST);
        
        if (empty($errors)) {
            // SERVIDOR: Guarda en base de datos
            $id = $this->paymentModel->create($_POST);
            
            // SERVIDOR: Redirige al CLIENTE
            header('Location: /index.php?controller=payment&action=index&success=created');
            exit;
        }
        
        // SERVIDOR: Devuelve formulario con errores al CLIENTE
        $members = $this->memberModel->getAll();
        $membershipTypes = $this->paymentModel->getMembershipTypes();
        $csrfToken = $this->csrfToken();
        require_once __DIR__ . '/../views/payments/create.php';
    }
    
    /**
     * SERVIDOR: Valida los datos recibidos del CLIENTE
     */
    private function validate($data) {
        $errors = [];
        
        // SERVIDOR: el miembro debe existir (no se confía en el <select> del CLIENTE)
        $memberId = $this->intParam($data['member_id'] ?? null);
        if ($memberId === null || !$this->memberModel->getById($memberId)) {
            $errors['member_id'] = 'Debe seleccionar un miembro';
        }
        
        // SERVIDOR: el tipo de membresía debe ser uno de los registrados
        $typeId = $this->intParam($data['membership_type_id'] ?? null);
        $typeIds = array_map('intval', array_column($this->paymentModel->getMembershipTypes(), 'id'));
        if ($typeId === null || !in_array($typeId, $typeIds, true)) {
            $errors['membership_type_id'] = 'Debe seleccionar un tipo de membresía';
        }
        
        if (isset($data['payment_method']) && !in_array($data['payment_method'], ['cash', 'card', 'transfer'], true)) {
            $errors['payment_method'] = 'Método de pago no válido';
        }
        
        if (empty($data['amount']) || !is_numeric($data['amount']) || $data['amount'] <= 0) {
            $errors['amount'] = 'El monto debe ser un número mayor a 0';
        }
        
        if (empty($data['payment_date'])) {
            $errors['payment_date'] = 'La fecha de pago es requerida';
        }
        
        return $errors;
    }
}

