<?php
/**
 * API para obter dados do cliente atual da sessão
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Tratar requisições OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Verificar se é uma requisição GET
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Método não permitido. Use GET.'
    ]);
    exit();
}

try {
    // Iniciar sessão se não estiver iniciada
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Verificar se há dados de cliente na sessão
    $customerData = [
        'customer_id' => null,
        'cpf' => null,
        'name' => null,
        'email' => null
    ];
    
    // Tentar obter dados da sessão
    if (isset($_SESSION['customer_id']) && $_SESSION['customer_id']) {
        $customerData['customer_id'] = $_SESSION['customer_id'];
    }
    
    if (isset($_SESSION['cpf']) && $_SESSION['cpf']) {
        $customerData['cpf'] = $_SESSION['cpf'];
    }
    
    if (isset($_SESSION['customer_name']) && $_SESSION['customer_name']) {
        $customerData['name'] = $_SESSION['customer_name'];
    }
    
    if (isset($_SESSION['customer_email']) && $_SESSION['customer_email']) {
        $customerData['email'] = $_SESSION['customer_email'];
    }
    
    // Se não encontrou dados na sessão, tentar obter do banco de dados
    if (!$customerData['customer_id']) {
        // Incluir arquivo de configuração do banco de dados
        require_once '../config.php';
        
        if (isset($pdo) && $pdo) {
            // Tentar obter dados do último cliente ativo
            $sql = "SELECT id, cpf, name, email FROM customers WHERE status = 'active' ORDER BY id DESC LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($customer) {
                $customerData['customer_id'] = $customer['id'];
                $customerData['cpf'] = $customer['cpf'];
                $customerData['name'] = $customer['name'];
                $customerData['email'] = $customer['email'];
            }
        }
    }
    
    // Se ainda não encontrou customer_id, usar padrão
    if (!$customerData['customer_id']) {
        $customerData['customer_id'] = 1; // ID padrão
    }
    
    // Resposta de sucesso
    echo json_encode([
        'success' => true,
        'message' => 'Dados do cliente obtidos com sucesso',
        'customer_id' => $customerData['customer_id'],
        'cpf' => $customerData['cpf'],
        'name' => $customerData['name'],
        'email' => $customerData['email']
    ]);
    
} catch (Exception $e) {
    // Log do erro
    error_log("Get Current Customer Error: " . $e->getMessage());
    
    // Resposta de erro com dados padrão
    echo json_encode([
        'success' => true,
        'message' => 'Usando dados padrão devido a erro: ' . $e->getMessage(),
        'customer_id' => 1,
        'cpf' => null,
        'name' => null,
        'email' => null
    ]);
} catch (Error $e) {
    // Log do erro fatal
    error_log("Get Current Customer Fatal Error: " . $e->getMessage());
    
    // Resposta de erro fatal com dados padrão
    echo json_encode([
        'success' => true,
        'message' => 'Usando dados padrão devido a erro fatal',
        'customer_id' => 1,
        'cpf' => null,
        'name' => null,
        'email' => null
    ]);
}
?>
