<?php
/**
 * API para obter product_id pelo token da compra
 */

// Usar a mesma configuração de conexão do sistema
require_once '../initialize.php';
require_once '../classes/DBConnection.php';

header('Content-Type: application/json');

// Log de debug
error_log('API get-product-by-token: Iniciando');
error_log('API get-product-by-token: GET data: ' . print_r($_GET, true));

$response = ['success' => false, 'message' => ''];

try {
    if (!isset($_GET['token']) || empty($_GET['token'])) {
        throw new Exception("Token da compra não fornecido");
    }

    $token = $_GET['token'];
    error_log('API get-product-by-token: Token recebido: ' . $token);

    // Usar a mesma conexão do sistema
    $db = new DBConnection();
    $conn = $db->conn;
    
    error_log('API get-product-by-token: Conexão estabelecida');

    // Busca o pedido pelo token
    $stmt = $conn->prepare("SELECT id, customer_id, product_id, order_token, total_amount, date_created FROM order_list WHERE order_token = ?");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();

    error_log('API get-product-by-token: Resultados encontrados: ' . $result->num_rows);

    if ($result->num_rows === 0) {
        // Debug: mostrar alguns tokens existentes
        $debug_result = $conn->query("SELECT order_token, product_id, date_created FROM order_list ORDER BY id DESC LIMIT 3");
        $debug_tokens = [];
        while ($row = $debug_result->fetch_assoc()) {
            $debug_tokens[] = $row;
        }
        error_log('API get-product-by-token: Tokens existentes: ' . json_encode($debug_tokens));
        
        throw new Exception("Pedido não encontrado para o token: " . $token);
    }

    $order = $result->fetch_assoc();
    error_log('API get-product-by-token: Pedido encontrado: ' . json_encode($order));

    // Verificar se o produto existe
    $stmt2 = $conn->prepare("SELECT id, name, price, status FROM product_list WHERE id = ?");
    $stmt2->bind_param('i', $order['product_id']);
    $stmt2->execute();
    $result2 = $stmt2->get_result();

    if ($result2->num_rows === 0) {
        throw new Exception("Produto não encontrado para ID: " . $order['product_id']);
    }

    $product = $result2->fetch_assoc();
    error_log('API get-product-by-token: Produto encontrado: ' . json_encode($product));

    $response = [
        'success' => true,
        'product_id' => $order['product_id'],
        'order_id' => $order['id'],
        'product_name' => $product['name'],
        'product_price' => $product['price'],
        'message' => 'Produto encontrado com sucesso'
    ];

} catch (Exception $e) {
    error_log('API get-product-by-token Error: ' . $e->getMessage());
    $response['message'] = $e->getMessage();
}

if (!headers_sent()) {
    header('Content-Type: application/json');
}

echo json_encode($response);
?>
