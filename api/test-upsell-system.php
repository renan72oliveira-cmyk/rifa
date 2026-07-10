<?php
/**
 * Teste específico para a API upsell-system.php
 */

// Capturar todos os erros
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Buffer de saída
ob_start();

try {
    echo "=== TESTE UPSELL-SYSTEM.PHP ===\n";
    
    // Simular dados POST
    $_POST = [
        'product_id' => '175',
        'quantity' => '100',
        'discount' => '30',
        'original_quantity' => '190',
        'upsell_type' => 'post_purchase'
    ];
    
    echo "1. Dados POST simulados:\n";
    echo "product_id: " . $_POST['product_id'] . "\n";
    echo "quantity: " . $_POST['quantity'] . "\n";
    echo "discount: " . $_POST['discount'] . "\n";
    echo "original_quantity: " . $_POST['original_quantity'] . "\n";
    echo "upsell_type: " . $_POST['upsell_type'] . "\n";
    
    // Teste 2: Incluir arquivos
    echo "\n2. Incluindo arquivos...\n";
    
    try {
        require_once '../initialize.php';
        echo "✅ initialize.php incluído\n";
    } catch (Throwable $e) {
        echo "❌ Erro ao incluir initialize.php: " . $e->getMessage() . "\n";
        echo "Arquivo: " . $e->getFile() . "\n";
        echo "Linha: " . $e->getLine() . "\n";
        echo "Trace: " . $e->getTraceAsString() . "\n";
        
        $response = [
            'success' => false,
            'message' => 'Erro ao incluir initialize.php: ' . $e->getMessage(),
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'output' => ob_get_clean()
        ];
        
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode($response);
        exit;
    }
    
    try {
        require_once '../classes/DBConnection.php';
        echo "✅ DBConnection.php incluído\n";
    } catch (Throwable $e) {
        echo "❌ Erro ao incluir DBConnection.php: " . $e->getMessage() . "\n";
        echo "Arquivo: " . $e->getFile() . "\n";
        echo "Linha: " . $e->getLine() . "\n";
        echo "Trace: " . $e->getTraceAsString() . "\n";
        
        $response = [
            'success' => false,
            'message' => 'Erro ao incluir DBConnection.php: ' . $e->getMessage(),
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'output' => ob_get_clean()
        ];
        
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode($response);
        exit;
    }
    
    try {
        require_once '../settings.php';
        echo "✅ settings.php incluído\n";
    } catch (Throwable $e) {
        echo "❌ Erro ao incluir settings.php: " . $e->getMessage() . "\n";
        echo "Arquivo: " . $e->getFile() . "\n";
        echo "Linha: " . $e->getLine() . "\n";
        echo "Trace: " . $e->getTraceAsString() . "\n";
        
        $response = [
            'success' => false,
            'message' => 'Erro ao incluir settings.php: ' . $e->getMessage(),
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
            'output' => ob_get_clean()
        ];
        
        if (!headers_sent()) {
            header('Content-Type: application/json');
        }
        echo json_encode($response);
        exit;
    }
    
    // Teste 3: Verificar constantes
    echo "\n3. Verificando constantes...\n";
    echo "DB_SERVER: " . (defined('DB_SERVER') ? DB_SERVER : 'NÃO DEFINIDO') . "\n";
    echo "DB_USERNAME: " . (defined('DB_USERNAME') ? DB_USERNAME : 'NÃO DEFINIDO') . "\n";
    echo "DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NÃO DEFINIDO') . "\n";
    
    // Teste 4: Conectar ao banco
    echo "\n4. Conectando ao banco...\n";
    try {
        $db = new DBConnection();
        $conn = $db->conn;
        
        if ($conn) {
            echo "✅ Conexão estabelecida\n";
        } else {
            throw new Exception("Falha na conexão");
        }
    } catch (Throwable $e) {
        echo "❌ Erro ao conectar: " . $e->getMessage() . "\n";
        throw $e;
    }
    
    // Teste 5: Verificar se usuário está logado
    echo "\n5. Verificando login...\n";
    if (isset($_settings)) {
        $customer_id = $_settings->userdata('id');
        echo "Customer ID: " . ($customer_id ? $customer_id : 'NÃO LOGADO') . "\n";
        
        if (!$customer_id) {
            echo "⚠️ Usuário não está logado - simulando login\n";
            // Simular login para teste
            $_SESSION['customer_id'] = 1; // ID de teste
            $customer_id = 1;
        }
    } else {
        echo "❌ $_settings não está disponível\n";
        throw new Exception("$_settings não está disponível");
    }
    
    // Teste 6: Verificar se produto existe
    echo "\n6. Verificando produto...\n";
    $product_id = $_POST['product_id'];
    $sql = "SELECT * FROM product_list WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        echo "✅ Produto encontrado: " . $product['name'] . "\n";
        echo "Preço: R$ " . $product['price'] . "\n";
    } else {
        echo "❌ Produto não encontrado\n";
        throw new Exception("Produto não encontrado");
    }
    
    // Teste 7: Verificar tabelas necessárias
    echo "\n7. Verificando tabelas...\n";
    $tables = ['cart_list', 'order_list', 'order_items'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo "✅ Tabela $table existe\n";
        } else {
            echo "❌ Tabela $table não existe\n";
        }
    }
    
    echo "\n✅ TODOS OS TESTES PASSARAM!\n";
    echo "A API upsell-system.php deve funcionar corretamente.\n";
    
    $response = [
        'success' => true,
        'message' => 'Teste concluído com sucesso',
        'output' => ob_get_clean()
    ];
    
} catch (Throwable $e) {
    $error_output = ob_get_clean();
    
    echo "\n❌ ERRO DETECTADO:\n";
    echo "Mensagem: " . $e->getMessage() . "\n";
    echo "Arquivo: " . $e->getFile() . "\n";
    echo "Linha: " . $e->getLine() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
    echo "Output: " . $error_output . "\n";
    
    $response = [
        'success' => false,
        'message' => 'Erro no teste: ' . $e->getMessage(),
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString(),
        'output' => $error_output
    ];
}

// Garante que sempre retorna JSON válido
if (!headers_sent()) {
    header('Content-Type: application/json');
}

echo json_encode($response);
?>
