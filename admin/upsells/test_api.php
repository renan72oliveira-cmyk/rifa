<?php
/**
 * Teste da API de configuração de upsell
 */

require_once '../settings.php';

echo "<h1>Teste da API de Upsell</h1>";

// Teste 1: Verificar se a tabela existe
echo "<h2>1. Verificando tabela upsell_config:</h2>";
$result = $conn->query("SHOW TABLES LIKE 'upsell_config'");
if ($result->num_rows > 0) {
    echo "✅ Tabela upsell_config existe<br>";
} else {
    echo "❌ Tabela upsell_config NÃO existe<br>";
}

// Teste 2: Verificar dados na tabela
echo "<h2>2. Verificando dados na tabela:</h2>";
$result = $conn->query("SELECT * FROM upsell_config WHERE id = 1");
if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
    echo "✅ Dados encontrados:<br>";
    echo "<pre>" . print_r($data, true) . "</pre>";
    
    // Decodificar JSON
    $abandonment_rules = json_decode($data['abandonment_rules'], true);
    $post_purchase_rules = json_decode($data['post_purchase_rules'], true);
    
    echo "<h3>Regras de Abandono:</h3>";
    echo "<pre>" . print_r($abandonment_rules, true) . "</pre>";
    
    echo "<h3>Regras de Pós-Compra:</h3>";
    echo "<pre>" . print_r($post_purchase_rules, true) . "</pre>";
} else {
    echo "❌ Nenhum dado encontrado na tabela<br>";
}

// Teste 3: Testar API diretamente
echo "<h2>3. Testando API:</h2>";
$api_url = '/api/upsell-config.php';
echo "URL da API: $api_url<br>";

// Simular requisição
ob_start();
include '../api/upsell-config.php';
$api_response = ob_get_clean();

echo "<h3>Resposta da API:</h3>";
echo "<pre>" . htmlspecialchars($api_response) . "</pre>";

// Decodificar resposta
$response_data = json_decode($api_response, true);
if ($response_data) {
    echo "<h3>Dados decodificados:</h3>";
    echo "<pre>" . print_r($response_data, true) . "</pre>";
} else {
    echo "❌ Erro ao decodificar JSON da API<br>";
}

echo "<h2>4. Teste de conexão:</h2>";
if ($conn->connect_error) {
    echo "❌ Erro de conexão: " . $conn->connect_error . "<br>";
} else {
    echo "✅ Conexão com banco OK<br>";
}

echo "<h2>5. Informações do sistema:</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "MySQL Version: " . $conn->server_info . "<br>";
echo "Database: " . DB_NAME . "<br>";
?>
