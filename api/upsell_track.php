<?php
require_once '../config.php';
require_once '../classes/UpsellManager.php';

header('Content-Type: application/json');

// Verificar método
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método não permitido']);
    exit();
}

// Obter dados JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Dados inválidos']);
    exit();
}

$action = $input['action'] ?? '';
$upsell_id = intval($input['upsell_id'] ?? 0);
$customer_id = intval($input['customer_id'] ?? 0);
$product_id = intval($input['product_id'] ?? 0);

if (!$action || !$upsell_id || !$customer_id || !$product_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Parâmetros obrigatórios ausentes']);
    exit();
}

$db = new DBConnection();
$conn = $db->conn;
$upsellManager = new UpsellManager($conn);

try {
    switch ($action) {
        case 'view':
            // Marcar como visualizado (já deve ter sido feito quando exibido)
            echo json_encode(['success' => true, 'message' => 'Visualização registrada']);
            break;
            
        case 'click':
            $upsellManager->markUpsellClicked($upsell_id, $customer_id, $product_id);
            echo json_encode(['success' => true, 'message' => 'Clique registrado']);
            break;
            
        case 'decline':
            // Registrar recusa
            $sql = "UPDATE upsell_history 
                    SET status = 'declined', expired_at = NOW() 
                    WHERE upsell_id = ? AND customer_id = ? AND product_id = ? 
                    AND status = 'shown' 
                    ORDER BY shown_at DESC LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('iii', $upsell_id, $customer_id, $product_id);
            $stmt->execute();
            
            echo json_encode(['success' => true, 'message' => 'Recusa registrada']);
            break;
            
        case 'convert':
            $order_id = intval($input['order_id'] ?? 0);
            if (!$order_id) {
                throw new Exception('ID do pedido obrigatório para conversão');
            }
            
            $upsellManager->markUpsellConverted($upsell_id, $customer_id, $product_id, $order_id);
            echo json_encode(['success' => true, 'message' => 'Conversão registrada']);
            break;
            
        default:
            throw new Exception('Ação inválida');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>
