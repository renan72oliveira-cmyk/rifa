<?php
/**
 * API Simplificada para criar pedido de upsell
 * Versão sem dependências externas
 */

// Usar a mesma configuração de conexão do sistema
require_once '../initialize.php';
require_once '../classes/DBConnection.php';
require_once '../settings.php';

header('Content-Type: application/json');

// Log de debug
error_log('Upsell Simple API: Iniciando processamento');
error_log('Upsell Simple API: POST data: ' . print_r($_POST, true));

$response = ['success' => false, 'message' => ''];

try {
    // Verifica se o usuário está logado
    $customer_id = $_settings->userdata('id');
    if (!$customer_id) {
        throw new Exception("Usuário não está logado");
    }
    
    error_log('Upsell Simple API: Customer ID: ' . $customer_id);
    
    // Usar a mesma conexão do sistema
    $db = new DBConnection();
    $conn = $db->conn;
    error_log('Upsell Simple API: Conexão estabelecida');

    // Valida parâmetros
    if (!isset($_POST['product_id']) || !isset($_POST['quantity']) || !isset($_POST['discount'])) {
        throw new Exception("Parâmetros obrigatórios não fornecidos");
    }
    
    error_log('Upsell Simple API: Parâmetros validados');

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

    error_log('Upsell Simple API: Buscando produto ID: ' . $product_id);
    error_log('Upsell Simple API: Resultados encontrados: ' . $result->num_rows);

    if ($result->num_rows === 0) {
        // Lista produtos disponíveis para debug
        $debug_result = $conn->query("SELECT id, name, status FROM product_list LIMIT 5");
        $debug_products = [];
        while ($row = $debug_result->fetch_assoc()) {
            $debug_products[] = $row;
        }
        error_log('Upsell Simple API: Produtos disponíveis: ' . json_encode($debug_products));
        throw new Exception("Produto não encontrado. Product ID: " . $product_id);
    }

    $product = $result->fetch_assoc();
    error_log('Upsell Simple API: Produto encontrado: ' . $product['name']);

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

    error_log('Upsell Simple API: Preços calculados - Original: ' . $original_price . ', Descontado: ' . $discounted_price . ', Total: ' . $total_amount);

    // Dados do cliente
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

    error_log('Upsell Simple API: Produto adicionado ao carrinho');

    // Gera token do pedido usando método simples
    $pref = date('Ymdhis');
    $code = uniqid();
    $order_token = md5($pref . $code);
    
    error_log('Upsell Simple API: Token gerado: ' . $order_token);

    // Cria o pedido usando a mesma estrutura do sistema
    $dateCreated = date('Y-m-d H:i:s');
    $payment_method = 'Upsell';
    $status = 1; // Pedido ativo

    // Insere o pedido principal
    $stmt = $conn->prepare("INSERT INTO order_list (customer_id, product_id, quantity, total_amount, payment_method, status, order_token, date_created, pix_code) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $pix_code = "PIX_" . $order_token . "_" . $total_amount;
    
    error_log('Upsell Simple API: Criando pedido - PIX: ' . $pix_code);
    
    $stmt->bind_param('iiidsiss', $customer_id, $product_id, $quantity, $total_amount, $payment_method, $status, $order_token, $dateCreated, $pix_code);
    
    if (!$stmt->execute()) {
        error_log('Upsell Simple API: Erro ao executar INSERT: ' . $conn->error);
        throw new Exception("Erro ao criar pedido: " . $conn->error);
    }

    $order_id = $conn->insert_id;
    error_log('Upsell Simple API: Pedido criado com ID: ' . $order_id);

    // Insere os itens do pedido
    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiid', $order_id, $product_id, $quantity, $discounted_price);
    
    if (!$stmt->execute()) {
        error_log('Upsell Simple API: Erro ao inserir itens: ' . $conn->error);
        throw new Exception("Erro ao adicionar itens do pedido: " . $conn->error);
    }

    error_log('Upsell Simple API: Itens do pedido inseridos');

    // Limpa o carrinho após criar o pedido
    $conn->query("DELETE FROM cart_list WHERE customer_id = '$customer_id'");

    // Registra o upsell para estatísticas
    $stmt = $conn->prepare("INSERT INTO upsell_history (customer_id, product_id, original_quantity, upsell_quantity, discount_percent, original_price, discounted_price, total_amount, cpf, upsell_type, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', NOW())");
    $stmt->bind_param('iiiiidddss', $customer_id, $product_id, $original_quantity, $quantity, $discount, $original_price, $discounted_price, $total_amount, $cpf, $upsell_type);
    
    if (!$stmt->execute()) {
        error_log('Upsell Simple API: Erro ao registrar histórico: ' . $conn->error);
        // Não falha o processo se o log der erro, apenas registra
    } else {
        error_log('Upsell Simple API: Histórico registrado com sucesso - Customer: ' . $customer_id . ', Product: ' . $product_id . ', Discount: ' . $discount . '%');
    }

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

    error_log('Upsell Simple API: Resposta preparada com sucesso');

} catch (Exception $e) {
    error_log('Upsell Simple API Error: ' . $e->getMessage());
    $response['message'] = $e->getMessage();
}

// Garante que sempre retorna JSON válido
if (!headers_sent()) {
    header('Content-Type: application/json');
}

echo json_encode($response);

// Funções auxiliares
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

function generatePixCode($amount, $customer_name, $order_token) {
    return "PIX_CODE_FOR_" . $order_token . "_AMOUNT_" . number_format($amount, 2, '.', '');
}
?>
