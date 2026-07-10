<?php
/**
 * API de debug para identificar problemas
 */

// Capturar todos os erros
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Buffer de saída para capturar erros
ob_start();

try {
    // Usar a mesma configuração de conexão do sistema
    require_once '../initialize.php';
    require_once '../classes/DBConnection.php';
    require_once '../settings.php';

    header('Content-Type: application/json');

    // Log de debug
    error_log('Upsell Debug API: Iniciando processamento');
    error_log('Upsell Debug API: POST data: ' . print_r($_POST, true));

    $response = ['success' => false, 'message' => '', 'debug' => []];

try {
    // Verifica se o usuário está logado
    $customer_id = $_settings->userdata('id');
    if (!$customer_id) {
        throw new Exception("Usuário não está logado");
    }
    
    $response['debug']['customer_id'] = $customer_id;
    error_log('Upsell Debug API: Customer ID: ' . $customer_id);
    
    // Usar a mesma conexão do sistema
    $db = new DBConnection();
    $conn = $db->conn;
    $response['debug']['connection'] = 'OK';
    error_log('Upsell Debug API: Conexão estabelecida');

    // Valida parâmetros
    if (!isset($_POST['product_id']) || !isset($_POST['quantity']) || !isset($_POST['discount'])) {
        throw new Exception("Parâmetros obrigatórios não fornecidos");
    }
    
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $discount = intval($_POST['discount']);
    $cpf = isset($_POST['cpf']) ? $_POST['cpf'] : '';
    $upsell_type = isset($_POST['upsell_type']) ? $_POST['upsell_type'] : 'post_purchase';
    $original_quantity = isset($_POST['original_quantity']) ? intval($_POST['original_quantity']) : 0;

    $response['debug']['params'] = [
        'product_id' => $product_id,
        'quantity' => $quantity,
        'discount' => $discount,
        'upsell_type' => $upsell_type,
        'original_quantity' => $original_quantity
    ];

    // Busca informações do produto
    $stmt = $conn->prepare("SELECT id, name, price, qty_numbers, status, slug FROM product_list WHERE id = ?");
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Produto não encontrado. Product ID: " . $product_id);
    }

    $product = $result->fetch_assoc();
    $response['debug']['product'] = $product;

    // Verifica se o produto está ativo
    if ($product['status'] != '1') {
        throw new Exception("Produto não está disponível para compra");
    }

    // Verifica se há cotas suficientes
    if ($quantity > $product['qty_numbers']) {
        throw new Exception("Quantidade solicitada excede o limite disponível");
    }

    // Calcula preço com desconto
    $original_price = $product['price'];
    $discounted_price = $original_price * (1 - ($discount / 100));
    $total_amount = $discounted_price * $quantity;

    $response['debug']['pricing'] = [
        'original_price' => $original_price,
        'discounted_price' => $discounted_price,
        'total_amount' => $total_amount
    ];

    // Dados do cliente
    $customer_fname = $_settings->userdata('firstname');
    $customer_lname = $_settings->userdata('lastname');
    $customer_phone = $_settings->userdata('phone');
    $customer_email = $_settings->userdata('email');
    $customer_cpf = $_settings->userdata('cpf');
    $customer_name = $customer_fname . ' ' . $customer_lname;

    $response['debug']['customer'] = [
        'name' => $customer_name,
        'email' => $customer_email,
        'phone' => $customer_phone,
        'cpf' => $customer_cpf
    ];

    // Limpa carrinho e adiciona produto
    $conn->query("DELETE FROM cart_list WHERE customer_id = '$customer_id'");
    
    $stmt = $conn->prepare("INSERT INTO cart_list (customer_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiid', $customer_id, $product_id, $quantity, $discounted_price);
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao adicionar produto ao carrinho: " . $conn->error);
    }

    $response['debug']['cart'] = 'OK';

    // Gera token simples
    $order_token = 'upsell_' . time() . '_' . rand(1000, 9999);
    $response['debug']['token'] = $order_token;

    // Cria pedido básico
    $dateCreated = date('Y-m-d H:i:s');
    $payment_method = 'Upsell';
    $status = 1;
    $pix_code = 'PIX_DEBUG_' . $order_token;

    $stmt = $conn->prepare("INSERT INTO order_list (customer_id, product_id, quantity, total_amount, payment_method, status, order_token, date_created, pix_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('iiidsiss', $customer_id, $product_id, $quantity, $total_amount, $payment_method, $status, $order_token, $dateCreated, $pix_code);
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao criar pedido: " . $conn->error);
    }

    $order_id = $conn->insert_id;
    $response['debug']['order_id'] = $order_id;

    // Adiciona itens do pedido
    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiid', $order_id, $product_id, $quantity, $discounted_price);
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao adicionar itens do pedido: " . $conn->error);
    }

    $response['debug']['order_items'] = 'OK';

    // Limpa carrinho
    $conn->query("DELETE FROM cart_list WHERE customer_id = '$customer_id'");

    // Registra upsell
    $stmt = $conn->prepare("INSERT INTO upsell_history (customer_id, product_id, original_quantity, upsell_quantity, discount_percent, original_price, discounted_price, total_amount, cpf, upsell_type, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', NOW())");
    $stmt->bind_param('iiiiidddss', $customer_id, $product_id, $original_quantity, $quantity, $discount, $original_price, $discounted_price, $total_amount, $cpf, $upsell_type);
    
    if (!$stmt->execute()) {
        error_log('Upsell Debug API: Erro ao registrar histórico: ' . $conn->error);
        // Não falha o processo se o log der erro, apenas registra
    } else {
        error_log('Upsell Debug API: Histórico registrado com sucesso - Customer: ' . $customer_id . ', Product: ' . $product_id . ', Discount: ' . $discount . '%');
    }

    $response['debug']['upsell_history'] = 'OK';

    $response = [
        'success' => true,
        'message' => 'Pedido de upsell criado com sucesso (debug)',
        'data' => [
            'order_id' => $order_id,
            'order_token' => $order_token,
            'product_id' => $product_id,
            'quantity' => $quantity,
            'discount' => $discount,
            'original_price' => $original_price,
            'discounted_price' => $discounted_price,
            'total_amount' => $total_amount,
            'product_name' => $product['name'],
            'product_slug' => $product['slug'],
            'pix_code' => $pix_code,
            'redirect_url' => '/compra/' . $order_token
        ],
        'debug' => $response['debug']
    ];

    error_log('Upsell Debug API: Resposta preparada com sucesso');

} catch (Exception $e) {
    error_log('Upsell Debug API Error: ' . $e->getMessage());
    $response['message'] = $e->getMessage();
    $response['debug']['error'] = $e->getMessage();
    $response['debug']['trace'] = $e->getTraceAsString();
}

} catch (Throwable $e) {
    // Captura qualquer erro fatal
    $error_output = ob_get_clean();
    error_log('Upsell Debug API Fatal Error: ' . $e->getMessage());
    error_log('Upsell Debug API Error Output: ' . $error_output);
    
    $response = [
        'success' => false,
        'message' => 'Erro fatal: ' . $e->getMessage(),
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
?>
