<?php
/**
 * Teste ultra simples para identificar o problema
 */

// Capturar todos os erros
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

// Buffer de saída
ob_start();

try {
    echo "=== TESTE SIMPLES ===\n";
    
    // Teste 1: Verificar se arquivos existem
    echo "1. Verificando arquivos...\n";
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
    
    // Teste 2: Tentar incluir initialize.php
    echo "\n2. Incluindo initialize.php...\n";
    try {
        require_once '../initialize.php';
        echo "✅ initialize.php incluído com sucesso\n";
    } catch (Throwable $e) {
        echo "❌ Erro ao incluir initialize.php: " . $e->getMessage() . "\n";
        echo "Arquivo: " . $e->getFile() . "\n";
        echo "Linha: " . $e->getLine() . "\n";
        throw $e;
    }
    
    // Teste 3: Verificar constantes
    echo "\n3. Verificando constantes...\n";
    echo "DB_SERVER: " . (defined('DB_SERVER') ? DB_SERVER : 'NÃO DEFINIDO') . "\n";
    echo "DB_USERNAME: " . (defined('DB_USERNAME') ? DB_USERNAME : 'NÃO DEFINIDO') . "\n";
    echo "DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NÃO DEFINIDO') . "\n";
    
    // Teste 4: Tentar incluir DBConnection.php
    echo "\n4. Incluindo DBConnection.php...\n";
    try {
        require_once '../classes/DBConnection.php';
        echo "✅ DBConnection.php incluído com sucesso\n";
    } catch (Throwable $e) {
        echo "❌ Erro ao incluir DBConnection.php: " . $e->getMessage() . "\n";
        echo "Arquivo: " . $e->getFile() . "\n";
        echo "Linha: " . $e->getLine() . "\n";
        throw $e;
    }
    
    // Teste 5: Tentar incluir settings.php
    echo "\n5. Incluindo settings.php...\n";
    try {
        require_once '../settings.php';
        echo "✅ settings.php incluído com sucesso\n";
    } catch (Throwable $e) {
        echo "❌ Erro ao incluir settings.php: " . $e->getMessage() . "\n";
        echo "Arquivo: " . $e->getFile() . "\n";
        echo "Linha: " . $e->getLine() . "\n";
        throw $e;
    }
    
    // Teste 6: Tentar conectar
    echo "\n6. Conectando ao banco...\n";
    try {
        $db = new DBConnection();
        $conn = $db->conn;
        
        if ($conn) {
            echo "✅ Conexão estabelecida com sucesso\n";
        } else {
            throw new Exception("Falha na conexão");
        }
    } catch (Throwable $e) {
        echo "❌ Erro ao conectar: " . $e->getMessage() . "\n";
        echo "Arquivo: " . $e->getFile() . "\n";
        echo "Linha: " . $e->getLine() . "\n";
        throw $e;
    }
    
    echo "\n✅ TODOS OS TESTES PASSARAM!\n";
    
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
