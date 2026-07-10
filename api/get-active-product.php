<?php
/**
 * API para obter um produto ativo (fallback)
 */

// Usar a mesma configuração de conexão do sistema
require_once '../initialize.php';
require_once '../classes/DBConnection.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    // Usar a mesma conexão do sistema
    $db = new DBConnection();
    $conn = $db->conn;
    
    // Busca o primeiro produto ativo
    $stmt = $conn->prepare("SELECT id, name, price, status FROM product_list WHERE status = '1' ORDER BY id LIMIT 1");
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Nenhum produto ativo encontrado");
    }

    $product = $result->fetch_assoc();

    $response = [
        'success' => true,
        'product_id' => $product['id'],
        'product_name' => $product['name'],
        'product_price' => $product['price'],
        'message' => 'Produto ativo encontrado'
    ];

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
