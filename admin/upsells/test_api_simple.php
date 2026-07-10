<?php
/**
 * Teste da API Simplificada de Upsell
 */

require_once '../settings.php';

echo "<h1>Teste da API Simplificada de Upsell</h1>";

// Teste 1: Verificar se a API existe
echo "<h2>1. Verificando arquivo da API:</h2>";
if (file_exists('../api/upsell-simple.php')) {
    echo "✅ Arquivo api/upsell-simple.php existe<br>";
} else {
    echo "❌ Arquivo api/upsell-simple.php NÃO existe<br>";
}

// Teste 2: Verificar conexão com banco
echo "<h2>2. Verificando conexão com banco:</h2>";
if ($conn->connect_error) {
    echo "❌ Erro de conexão: " . $conn->connect_error . "<br>";
} else {
    echo "✅ Conexão com banco OK<br>";
}

// Teste 3: Verificar tabelas necessárias
echo "<h2>3. Verificando tabelas:</h2>";
$tables = ['cart_list', 'order_list', 'order_items', 'upsell_history'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "✅ Tabela $table existe<br>";
    } else {
        echo "❌ Tabela $table NÃO existe<br>";
    }
}

// Teste 4: Verificar se usuário está logado
echo "<h2>4. Verificando sessão do usuário:</h2>";
if ($_settings->userdata('id')) {
    echo "✅ Usuário logado - ID: " . $_settings->userdata('id') . "<br>";
    echo "Nome: " . $_settings->userdata('firstname') . " " . $_settings->userdata('lastname') . "<br>";
} else {
    echo "❌ Usuário NÃO está logado<br>";
}

// Teste 5: Verificar produtos disponíveis
echo "<h2>5. Verificando produtos disponíveis:</h2>";
$result = $conn->query("SELECT id, name, price, status FROM product_list WHERE status = '1' LIMIT 5");
if ($result->num_rows > 0) {
    echo "✅ Produtos disponíveis:<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- ID: {$row['id']}, Nome: {$row['name']}, Preço: R$ {$row['price']}<br>";
    }
} else {
    echo "❌ Nenhum produto disponível encontrado<br>";
}

// Teste 6: Simular requisição POST
echo "<h2>6. Simulando requisição POST:</h2>";
if ($_settings->userdata('id') && $result->num_rows > 0) {
    $product = $result->fetch_assoc();
    
    // Simula dados POST
    $_POST['product_id'] = $product['id'];
    $_POST['quantity'] = 50;
    $_POST['discount'] = 20;
    $_POST['cpf'] = '';
    $_POST['upsell_type'] = 'post_purchase';
    $_POST['original_quantity'] = 0;
    
    echo "Dados simulados:<br>";
    echo "- Product ID: " . $_POST['product_id'] . "<br>";
    echo "- Quantity: " . $_POST['quantity'] . "<br>";
    echo "- Discount: " . $_POST['discount'] . "%<br>";
    
    // Captura output da API
    ob_start();
    include '../api/upsell-simple.php';
    $api_response = ob_get_clean();
    
    echo "<h3>Resposta da API:</h3>";
    echo "<pre>" . htmlspecialchars($api_response) . "</pre>";
    
    // Decodifica resposta
    $response_data = json_decode($api_response, true);
    if ($response_data) {
        echo "<h3>Dados decodificados:</h3>";
        echo "<pre>" . print_r($response_data, true) . "</pre>";
        
        if ($response_data['success']) {
            echo "✅ API funcionando corretamente!<br>";
        } else {
            echo "❌ API retornou erro: " . $response_data['message'] . "<br>";
        }
    } else {
        echo "❌ Erro ao decodificar JSON da API<br>";
    }
} else {
    echo "❌ Não é possível simular requisição (usuário não logado ou sem produtos)<br>";
}

echo "<h2>7. Informações do sistema:</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "MySQL Version: " . $conn->server_info . "<br>";
echo "Database: " . DB_NAME . "<br>";
echo "Server: " . DB_SERVER . "<br>";
?>
