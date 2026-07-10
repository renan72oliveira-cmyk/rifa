<?php
/**
 * API de teste simples para upsell
 */

// Capturar todos os erros
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

header('Content-Type: application/json');

try {
    // Incluir configurações básicas
    require_once '../settings.php';
    
    error_log('Upsell Test API: Iniciando');
    
    $response = ['success' => false, 'message' => '', 'debug' => []];
    
    // Verificar se usuário está logado
    $customer_id = $_settings->userdata('id');
    if (!$customer_id) {
        throw new Exception("Usuário não está logado");
    }
    
    $response['debug']['customer_id'] = $customer_id;
    error_log('Upsell Test API: Customer ID: ' . $customer_id);
    
    // Verificar conexão
    if (!$conn) {
        throw new Exception("Erro de conexão com banco");
    }
    
    $response['debug']['connection'] = 'OK';
    error_log('Upsell Test API: Conexão OK');
    
    // Validar parâmetros
    if (!isset($_POST['product_id']) || !isset($_POST['quantity']) || !isset($_POST['discount'])) {
        throw new Exception("Parâmetros obrigatórios não fornecidos");
    }
    
    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $discount = intval($_POST['discount']);
    $upsell_type = isset($_POST['upsell_type']) ? $_POST['upsell_type'] : 'post_purchase';
    $original_quantity = isset($_POST['original_quantity']) ? intval($_POST['original_quantity']) : 0;
    
    $response['debug']['parameters'] = [
        'product_id' => $product_id,
        'quantity' => $quantity,
        'discount' => $discount,
        'upsell_type' => $upsell_type,
        'original_quantity' => $original_quantity
    ];
    
    error_log('Upsell Test API: Parâmetros: ' . json_encode($response['debug']['parameters']));
    
    // Buscar produto
    $stmt = $conn->prepare("SELECT id, name, price FROM product_list WHERE id = ?");
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        throw new Exception("Produto não encontrado");
    }
    
    $product = $result->fetch_assoc();
    $response['debug']['product'] = $product;
    error_log('Upsell Test API: Produto encontrado: ' . $product['name']);
    
    // Calcular preços
    $original_price = floatval($product['price']);
    $discounted_price = $original_price * (1 - $discount / 100);
    $total_amount = $discounted_price * $quantity;
    
    $response['debug']['prices'] = [
        'original_price' => $original_price,
        'discounted_price' => $discounted_price,
        'total_amount' => $total_amount
    ];
    
    error_log('Upsell Test API: Preços calculados');
    
    // Gerar token
    $order_token = md5(uniqid() . time());
    $response['debug']['order_token'] = $order_token;
    
    // Criar pedido
    $stmt = $conn->prepare("INSERT INTO order_list (customer_id, product_id, quantity, total_amount, payment_method, status, order_token, date_created) VALUES (?, ?, ?, ?, 'Upsell', 1, ?, NOW())");
    $stmt->bind_param('iiids', $customer_id, $product_id, $quantity, $total_amount, $order_token);
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao criar pedido: " . $conn->error);
    }
    
    $order_id = $conn->insert_id;
    $response['debug']['order_id'] = $order_id;
    error_log('Upsell Test API: Pedido criado com ID: ' . $order_id);
    
    // Salvar histórico de upsell (usando estrutura atual da tabela)
    // Primeiro, vamos tentar com a estrutura mais simples
    $stmt = $conn->prepare("INSERT INTO upsell_history (customer_id, product_id, original_quantity, upsell_quantity, discount_percent, original_price, discounted_price, total_amount, upsell_type, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed', NOW())");
    $stmt->bind_param('iiiiiddss', $customer_id, $product_id, $original_quantity, $quantity, $discount, $original_price, $discounted_price, $total_amount, $upsell_type);
    
    if (!$stmt->execute()) {
        // Se falhou, tentar com estrutura alternativa (sem original_quantity)
        error_log('Upsell Test API: Primeira tentativa falhou, tentando estrutura alternativa: ' . $conn->error);
        
        $stmt = $conn->prepare("INSERT INTO upsell_history (customer_id, product_id, upsell_quantity, discount_percent, original_price, discounted_price, total_amount, upsell_type, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'completed', NOW())");
        $stmt->bind_param('iiiddss', $customer_id, $product_id, $quantity, $discount, $original_price, $discounted_price, $total_amount, $upsell_type);
        
        if (!$stmt->execute()) {
            // Se ainda falhou, tentar com estrutura mais básica
            error_log('Upsell Test API: Segunda tentativa falhou, tentando estrutura básica: ' . $conn->error);
            
            $stmt = $conn->prepare("INSERT INTO upsell_history (customer_id, product_id, quantity, discount_applied, original_price, final_price, upsell_type, status, shown_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'converted', NOW())");
            $stmt->bind_param('iiidds', $customer_id, $product_id, $quantity, $discount, $original_price, $discounted_price, $upsell_type);
            
            if (!$stmt->execute()) {
                error_log('Upsell Test API: Todas as tentativas falharam: ' . $conn->error);
                // Não falha se o histórico der erro
            } else {
                error_log('Upsell Test API: Histórico salvo com estrutura básica');
            }
        } else {
            error_log('Upsell Test API: Histórico salvo com estrutura alternativa');
        }
    } else {
        error_log('Upsell Test API: Histórico salvo com estrutura simples');
    }
    
    // Sucesso
    $response['success'] = true;
    $response['message'] = 'Upsell criado com sucesso';
    $response['data'] = [
        'order_id' => $order_id,
        'order_token' => $order_token,
        'redirect_url' => '/compra/' . $order_token
    ];
    
    error_log('Upsell Test API: Sucesso completo');
    
} catch (Exception $e) {
    error_log('Upsell Test API Error: ' . $e->getMessage());
    error_log('Upsell Test API Stack: ' . $e->getTraceAsString());
    
    $response['success'] = false;
    $response['message'] = 'Erro: ' . $e->getMessage();
    $response['debug']['error'] = [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ];
}

echo json_encode($response, JSON_PRETTY_PRINT);
?>
