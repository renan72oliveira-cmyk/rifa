<?php
/**
 * API de teste ultra simples para identificar problemas
 */

// Capturar todos os erros
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Buffer de saída para capturar erros
ob_start();

try {
    echo "Iniciando teste...\n";
    
    // Teste 1: Verificar se arquivos existem
    echo "Teste 1: Verificando arquivos...\n";
    $files = [
        '../initialize.php',
        '../classes/DBConnection.php',
        '../settings.php'
    ];
    
    foreach ($files as $file) {
        if (file_exists($file)) {
            echo "✅ $file existe\n";
        } else {
            echo "❌ $file não existe\n";
        }
    }
    
    // Teste 2: Tentar incluir arquivos
    echo "\nTeste 2: Incluindo arquivos...\n";
    
    try {
        if (file_exists('../initialize.php')) {
            require_once '../initialize.php';
            echo "✅ initialize.php incluído\n";
        } else {
            throw new Exception("initialize.php não encontrado");
        }
        
        if (file_exists('../classes/DBConnection.php')) {
            require_once '../classes/DBConnection.php';
            echo "✅ DBConnection.php incluído\n";
        } else {
            throw new Exception("DBConnection.php não encontrado");
        }
        
        if (file_exists('../settings.php')) {
            require_once '../settings.php';
            echo "✅ settings.php incluído\n";
        } else {
            throw new Exception("settings.php não encontrado");
        }
    } catch (Throwable $e) {
        echo "❌ Erro ao incluir arquivos: " . $e->getMessage() . "\n";
        echo "Arquivo: " . $e->getFile() . "\n";
        echo "Linha: " . $e->getLine() . "\n";
        throw $e;
    }
    
    // Teste 3: Verificar constantes
    echo "\nTeste 3: Verificando constantes...\n";
    echo "DB_SERVER: " . (defined('DB_SERVER') ? DB_SERVER : 'NÃO DEFINIDO') . "\n";
    echo "DB_USERNAME: " . (defined('DB_USERNAME') ? DB_USERNAME : 'NÃO DEFINIDO') . "\n";
    echo "DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NÃO DEFINIDO') . "\n";
    
    // Teste 4: Tentar conectar
    echo "\nTeste 4: Conectando ao banco...\n";
    $db = new DBConnection();
    $conn = $db->conn;
    
    if ($conn) {
        echo "✅ Conexão estabelecida\n";
    } else {
        throw new Exception("Falha na conexão");
    }
    
    // Teste 5: Verificar se usuário está logado
    echo "\nTeste 5: Verificando login...\n";
    if (isset($_settings)) {
        $customer_id = $_settings->userdata('id');
        echo "Customer ID: " . ($customer_id ? $customer_id : 'NÃO LOGADO') . "\n";
    } else {
        echo "❌ $_settings não está disponível\n";
    }
    
    // Teste 6: Verificar dados POST
    echo "\nTeste 6: Dados POST recebidos...\n";
    echo "POST data: " . print_r($_POST, true) . "\n";
    
    // Teste 7: Verificar tabelas
    echo "\nTeste 7: Verificando tabelas...\n";
    $tables = ['product_list', 'order_list', 'cart_list', 'upsell_history'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result && $result->num_rows > 0) {
            echo "✅ Tabela $table existe\n";
        } else {
            echo "❌ Tabela $table não existe\n";
        }
    }
    
    echo "\n✅ Todos os testes passaram!\n";
    
    $response = [
        'success' => true,
        'message' => 'Teste concluído com sucesso',
        'debug' => [
            'output' => ob_get_clean(),
            'post_data' => $_POST,
            'customer_id' => $customer_id ?? null
        ]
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
