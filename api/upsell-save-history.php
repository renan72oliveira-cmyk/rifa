<?php
/**
 * API para salvar histórico de upsells na tabela upsell_history
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Tratar requisições OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Verificar se é uma requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Método não permitido. Use POST.'
    ]);
    exit();
}

try {
    // Incluir arquivo de configuração do banco de dados
    require_once '../config.php';
    
    // Verificar se a conexão com o banco está disponível
    if (!isset($conn) || !$conn) {
        throw new Exception('Conexão com banco de dados não disponível');
    }
    
    // Ler dados JSON do corpo da requisição
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (json_last_error() !== JSON_ERROR_NONE) {
        throw new Exception('JSON inválido: ' . json_last_error_msg());
    }
    
    // Validar dados obrigatórios
    $required_fields = [
        'customer_id', 'product_id', 'upsell_quantity', 'discount_percent',
        'original_price', 'discounted_price', 'total_amount', 'upsell_type'
    ];
    
    $missing_fields = [];
    foreach ($required_fields as $field) {
        if (!isset($data[$field]) || $data[$field] === null || $data[$field] === '') {
            $missing_fields[] = $field;
        }
    }
    
    if (!empty($missing_fields)) {
        throw new Exception("Campos obrigatórios não informados: " . implode(', ', $missing_fields));
    }
    
    // Preparar dados para inserção
    $upsellData = [
        'customer_id' => (int)$data['customer_id'],
        'product_id' => (int)$data['product_id'],
        'original_quantity' => isset($data['original_quantity']) ? (int)$data['original_quantity'] : 0,
        'upsell_quantity' => (int)$data['upsell_quantity'],
        'discount_percent' => (int)$data['discount_percent'],
        'original_price' => (float)$data['original_price'],
        'discounted_price' => (float)$data['discounted_price'],
        'total_amount' => (float)$data['total_amount'],
        'cpf' => isset($data['cpf']) ? $data['cpf'] : null,
        'upsell_type' => in_array($data['upsell_type'], ['abandonment', 'post_purchase']) ? $data['upsell_type'] : 'post_purchase',
        'status' => isset($data['status']) ? $data['status'] : 'pending',
        'order_id' => isset($data['order_id']) ? $data['order_id'] : null
    ];
    
    // Validar tipos de dados
    if ($upsellData['customer_id'] <= 0) {
        throw new Exception('customer_id deve ser um número positivo');
    }
    
    if ($upsellData['product_id'] <= 0) {
        throw new Exception('product_id deve ser um número positivo');
    }
    
    if ($upsellData['upsell_quantity'] <= 0) {
        throw new Exception('upsell_quantity deve ser um número positivo');
    }
    
    if ($upsellData['discount_percent'] < 0 || $upsellData['discount_percent'] > 100) {
        throw new Exception('discount_percent deve estar entre 0 e 100');
    }
    
    if ($upsellData['original_price'] < 0) {
        throw new Exception('original_price deve ser um valor positivo');
    }
    
    if ($upsellData['discounted_price'] < 0) {
        throw new Exception('discounted_price deve ser um valor positivo');
    }
    
    if ($upsellData['total_amount'] < 0) {
        throw new Exception('total_amount deve ser um valor positivo');
    }
    
    // Validar CPF se fornecido
    if ($upsellData['cpf'] && !preg_match('/^\d{3}\.\d{3}\.\d{3}-\d{2}$/', $upsellData['cpf'])) {
        // Se não está no formato correto, tentar formatar
        $cpfNumbers = preg_replace('/\D/', '', $upsellData['cpf']);
        if (strlen($cpfNumbers) === 11) {
            $upsellData['cpf'] = substr($cpfNumbers, 0, 3) . '.' . 
                                substr($cpfNumbers, 3, 3) . '.' . 
                                substr($cpfNumbers, 6, 3) . '-' . 
                                substr($cpfNumbers, 9, 2);
        } else {
            throw new Exception('CPF inválido');
        }
    }
    
    // Verificar se a tabela existe
    $tableCheck = $conn->query("SHOW TABLES LIKE 'upsell_history'");
    if ($tableCheck->num_rows === 0) {
        throw new Exception('Tabela upsell_history não existe. Execute o SQL de criação primeiro.');
    }
    
    // Preparar query de inserção com MySQLi
    $sql = "INSERT INTO upsell_history (
        customer_id, product_id, original_quantity, upsell_quantity, 
        discount_percent, original_price, discounted_price, total_amount, 
        cpf, upsell_type, status, order_id, created_at, updated_at
    ) VALUES (
        " . (int)$upsellData['customer_id'] . ", 
        " . (int)$upsellData['product_id'] . ", 
        " . (int)$upsellData['original_quantity'] . ", 
        " . (int)$upsellData['upsell_quantity'] . ",
        " . (int)$upsellData['discount_percent'] . ", 
        " . (float)$upsellData['original_price'] . ", 
        " . (float)$upsellData['discounted_price'] . ", 
        " . (float)$upsellData['total_amount'] . ",
        " . ($upsellData['cpf'] ? "'" . $conn->real_escape_string($upsellData['cpf']) . "'" : "NULL") . ", 
        '" . $conn->real_escape_string($upsellData['upsell_type']) . "', 
        '" . $conn->real_escape_string($upsellData['status']) . "', 
        " . ($upsellData['order_id'] ? "'" . $conn->real_escape_string($upsellData['order_id']) . "'" : "NULL") . ", 
        NOW(), NOW()
    )";
    
    // Executar inserção
    $result = $conn->query($sql);
    
    if (!$result) {
        throw new Exception('Erro ao inserir dados na tabela upsell_history: ' . $conn->error);
    }
    
    // Obter ID do registro inserido
    $upsellId = $conn->insert_id;
    
    // Resposta de sucesso
    echo json_encode([
        'success' => true,
        'message' => 'Histórico do upsell salvo com sucesso',
        'upsell_id' => $upsellId,
        'data' => [
            'customer_id' => $upsellData['customer_id'],
            'product_id' => $upsellData['product_id'],
            'upsell_quantity' => $upsellData['upsell_quantity'],
            'discount_percent' => $upsellData['discount_percent'],
            'total_amount' => $upsellData['total_amount'],
            'upsell_type' => $upsellData['upsell_type'],
            'status' => $upsellData['status']
        ]
    ]);
    
} catch (Exception $e) {
    // Resposta de erro
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} catch (Error $e) {
    // Resposta de erro fatal
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro interno do servidor'
    ]);
}
?>
