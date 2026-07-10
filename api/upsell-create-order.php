<?php
/**
 * API para criar pedido completo de upsell
 * Gera um novo pedido automaticamente sem precisar de checkout
 */

require_once '../settings.php';
header('Content-Type: application/json');

// Log de debug
error_log('Upsell API: Iniciando processamento');
error_log('Upsell API: POST data: ' . print_r($_POST, true));

$response = ['success' => false, 'message' => ''];

try {
    // Verifica se o usuário está logado
    $customer_id = $_settings->userdata('id');
    if (!$customer_id) {
        throw new Exception("Usuário não está logado");
    }
    
    error_log('Upsell API: Customer ID: ' . $customer_id);

    // Valida parâmetros
    if (!isset($_POST['product_id']) || !isset($_POST['quantity']) || !isset($_POST['discount'])) {
        throw new Exception("Parâmetros obrigatórios não fornecidos");
    }
    
    error_log('Upsell API: Parâmetros validados');

    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $discount = intval($_POST['discount']);
    $cpf = isset($_POST['cpf']) ? $_POST['cpf'] : '';
    $upsell_type = isset($_POST['upsell_type']) ? $_POST['upsell_type'] : 'post_purchase';
    $original_quantity = isset($_POST['original_quantity']) ? intval($_POST['original_quantity']) : 0;

    // Busca informações do produto
    $stmt = $conn->prepare("SELECT id, name, price, qty_numbers, status, slug FROM product_list WHERE id = ?");
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Produto não encontrado");
    }

    $product = $result->fetch_assoc();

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
    $discounted_price = $original_price * (1 - $discount / 100);
    $total_amount = $discounted_price * $quantity;

    // Dados do cliente
    $customer_id = $_settings->userdata('id');
    $customer_fname = $_settings->userdata('firstname');
    $customer_lname = $_settings->userdata('lastname');
    $customer_phone = $_settings->userdata('phone');
    $customer_email = $_settings->userdata('email');
    $customer_name = $customer_fname . ' ' . $customer_lname;

    // Usa o sistema existente de criação de pedidos
    // Primeiro, adiciona ao carrinho
    $conn->query("DELETE FROM cart_list WHERE customer_id = '$customer_id'");
    
    $stmt = $conn->prepare("INSERT INTO cart_list (customer_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiid', $customer_id, $product_id, $quantity, $discounted_price);
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao adicionar produto ao carrinho: " . $conn->error);
    }

    // Gera token do pedido usando o mesmo sistema
    $pref = date('Ymdhis.u');
    $code = uniqidReal();
    $order_token = md5($pref . $code);
    
    error_log('Upsell API: Token gerado: ' . $order_token);

    // Cria o pedido usando a mesma estrutura do sistema
    $dateCreated = date('Y-m-d H:i:s');
    $payment_method = 'Upsell';
    $status = 1; // Pedido ativo

    // Insere o pedido principal
    $stmt = $conn->prepare("INSERT INTO order_list (customer_id, product_id, quantity, total_amount, payment_method, status, order_token, date_created, pix_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $pix_code = generatePixCode($total_amount, $customer_name, $order_token);
    
    error_log('Upsell API: Criando pedido - PIX: ' . $pix_code);
    
    $stmt->bind_param('iiidsiss', $customer_id, $product_id, $quantity, $total_amount, $payment_method, $status, $order_token, $dateCreated, $pix_code);
    
    if (!$stmt->execute()) {
        error_log('Upsell API: Erro ao executar INSERT: ' . $conn->error);
        throw new Exception("Erro ao criar pedido: " . $conn->error);
    }

    $order_id = $conn->insert_id;

    // Insere os itens do pedido
    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiid', $order_id, $product_id, $quantity, $discounted_price);
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao adicionar itens do pedido: " . $conn->error);
    }

    // Limpa o carrinho após criar o pedido
    $conn->query("DELETE FROM cart_list WHERE customer_id = '$customer_id'");

    // Enviar para Utmify (waiting_payment)
    if (function_exists('processOrderCreated')) {
        processOrderCreated($order_id);
    }

    // Registra o upsell para estatísticas
    $stmt = $conn->prepare("INSERT INTO upsell_history (customer_id, product_id, original_quantity, upsell_quantity, discount_percent, original_price, discounted_price, total_amount, cpf, upsell_type, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', NOW())");
    $stmt->bind_param('iiiiidddss', $customer_id, $product_id, $original_quantity, $quantity, $discount, $original_price, $discounted_price, $total_amount, $cpf, $upsell_type);
    $stmt->execute();

    $response = [
        'success' => true,
        'message' => 'Pedido de upsell criado com sucesso',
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
        ]
    ];

} catch (Exception $e) {
    error_log('Upsell API Error: ' . $e->getMessage());
    $response['message'] = $e->getMessage();
}

// Garante que sempre retorna JSON válido
if (!headers_sent()) {
    header('Content-Type: application/json');
}

echo json_encode($response);

/**
 * Gera código PIX
 */
function generatePixCode($amount, $customer_name, $order_token) {
    // Implementação básica - você pode integrar com sua API de PIX
    return "PIX_" . $order_token . "_" . $amount;
}

/**
 * Gera ID único
 */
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
