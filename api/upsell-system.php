<?php
/**
 * API para criar pedido de upsell usando os métodos existentes do sistema
 */

// Capturar todos os erros
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Buffer de saída para capturar erros
ob_start();

// Garantir que sempre retorna JSON válido
if (!headers_sent()) {
    header('Content-Type: application/json');
}

$response = ['success' => false, 'message' => ''];

try {
    // Usar a mesma configuração de conexão do sistema
    require_once '../initialize.php';
    require_once '../classes/DBConnection.php';
    require_once '../settings.php';

    // Log de debug
    error_log('Upsell System API: Iniciando processamento');
    error_log('Upsell System API: POST data: ' . print_r($_POST, true));
    
    // Verifica se o usuário está logado
    $customer_id = $_settings->userdata('id');
    if (!$customer_id) {
        throw new Exception("Usuário não está logado");
    }
    
    error_log('Upsell System API: Customer ID: ' . $customer_id);
    
    // Usar a mesma conexão do sistema
    $db = new DBConnection();
    $conn = $db->conn;
    
    if (!$conn) {
        throw new Exception("Falha na conexão com o banco de dados");
    }
    
    error_log('Upsell System API: Conexão estabelecida');
    
    // Validar dados recebidos
    $product_id = $_POST['product_id'] ?? null;
    $quantity = $_POST['quantity'] ?? null;
    $discount = $_POST['discount'] ?? null;
    $original_quantity = $_POST['original_quantity'] ?? null;
    $upsell_type = $_POST['upsell_type'] ?? null;
    
    if (!$product_id || !$quantity || !$discount || !$original_quantity || !$upsell_type) {
        throw new Exception("Dados obrigatórios não fornecidos");
    }
    
    error_log('Upsell System API: Dados validados - Product ID: ' . $product_id . ', Quantity: ' . $quantity . ', Discount: ' . $discount);
    
    // Buscar produto
    $product_query = "SELECT * FROM product_list WHERE id = ?";
    $product_stmt = $conn->prepare($product_query);
    $product_stmt->bind_param("i", $product_id);
    $product_stmt->execute();
    $product_result = $product_stmt->get_result();
    
    if ($product_result->num_rows === 0) {
        throw new Exception("Produto não encontrado");
    }
    
    $product = $product_result->fetch_assoc();
    error_log('Upsell System API: Produto encontrado - ' . $product['name']);
    
    // Calcular preço com desconto
    $original_price = $product['price'];
    $discounted_price = $original_price * (1 - $discount / 100);
    $total_price = $discounted_price * $quantity;
    
    error_log('Upsell System API: Preço calculado - Original: ' . $original_price . ', Descontado: ' . $discounted_price . ', Total: ' . $total_price);
    
    // Gerar token único para o pedido (igual ao sistema)
    $pref = date("Ymdhis.u");
    $code = uniqidReal();
    $order_token = md5($pref . $code);
    
    // Inserir pedido na tabela order_list (igual ao sistema)
    $order_query = "INSERT INTO order_list (customer_id, product_id, quantity, price, discount, total_amount, status, order_token, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, NOW())";
    $order_stmt = $conn->prepare($order_query);
    $order_stmt->bind_param("iiidds", $customer_id, $product_id, $quantity, $discounted_price, $discount, $total_price, $order_token);
    
    if (!$order_stmt->execute()) {
        throw new Exception("Erro ao criar pedido: " . $order_stmt->error);
    }
    
    $order_id = $conn->insert_id;
    error_log('Upsell System API: Pedido criado - ID: ' . $order_id . ', Token: ' . $order_token);
    
    // Inserir histórico de upsell
    $upsell_query = "INSERT INTO upsell_history (order_id, customer_id, product_id, original_quantity, additional_quantity, discount_percent, upsell_type, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
    $upsell_stmt = $conn->prepare($upsell_query);
    $upsell_stmt->bind_param("iiiiids", $order_id, $customer_id, $product_id, $original_quantity, $quantity, $discount, $upsell_type);
    
    if (!$upsell_stmt->execute()) {
        error_log('Upsell System API: Aviso - Não foi possível salvar histórico de upsell: ' . $upsell_stmt->error);
    }
    
    error_log('Upsell System API: Histórico de upsell salvo');
    
    // Preparar resposta de sucesso (igual ao sistema)
    $response = [
        'status' => 'success',
        'message' => 'Pedido criado com sucesso',
        'order_id' => $order_id,
        'order_token' => $order_token,
        'redirect' => '/compra/' . $order_token,
        'debug' => [
            'product_id' => $product_id,
            'quantity' => $quantity,
            'discount' => $discount,
            'total_price' => $total_price,
            'customer_id' => $customer_id
        ]
    ];

    error_log('Upsell System API: Resposta preparada com sucesso');

} catch (Exception $e) {
    $error_output = ob_get_clean();
    error_log('Upsell System API Error: ' . $e->getMessage());
    error_log('Upsell System API Error Output: ' . $error_output);
    
    $response = [
        'status' => 'failed',
        'error' => 'Erro: ' . $e->getMessage(),
        'debug' => [
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'output' => $error_output
        ]
    ];
} catch (Throwable $e) {
    $error_output = ob_get_clean();
    error_log('Upsell System API Fatal Error: ' . $e->getMessage());
    error_log('Upsell System API Error Output: ' . $error_output);
    
    $response = [
        'status' => 'failed',
        'error' => 'Erro fatal: ' . $e->getMessage(),
        'debug' => [
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'output' => $error_output
        ]
    ];
}

// Garante que sempre retorna JSON válido
if (!headers_sent()) {
    header('Content-Type: application/json');
}

echo json_encode($response);

// Função auxiliar para gerar ID único (igual ao sistema)
function uniqidReal($lenght = 13) {
    if (function_exists("random_bytes")) {
        $bytes = random_bytes(ceil($lenght / 2));
    } elseif (function_exists("openssl_random_pseudo_bytes")) {
        $bytes = openssl_random_pseudo_bytes(ceil($lenght / 2));
    } else {
        throw new Exception("no cryptographically secure random function available");
    }
    return substr(bin2hex($bytes), 0, $lenght);
}
?>