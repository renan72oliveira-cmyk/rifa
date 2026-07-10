<?php
/**
 * Debug específico para product_id
 */

require_once '../settings.php';

echo "<h1>🔍 Debug do Product ID</h1>";

// Simula a URL atual
$current_url = $_SERVER['REQUEST_URI'];
echo "<h2>1. URL Atual:</h2>";
echo "URL: " . $current_url . "<br>";

// Extrai token da URL
$pathMatch = preg_match('/\/compra\/(.+)/', $current_url, $matches);
if ($pathMatch && isset($matches[1])) {
    $token = $matches[1];
    echo "Token extraído: " . $token . "<br>";
    
    // Busca o pedido pelo token
    $stmt = $conn->prepare("SELECT id, product_id, customer_id, total_amount, order_token FROM order_list WHERE order_token = ?");
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $order = $result->fetch_assoc();
        echo "<h3>Pedido encontrado:</h3>";
        echo "<pre>" . print_r($order, true) . "</pre>";
        
        $product_id = $order['product_id'];
        echo "Product ID do pedido: " . $product_id . "<br>";
        
        // Busca informações do produto
        $stmt = $conn->prepare("SELECT id, name, price, status FROM product_list WHERE id = ?");
        $stmt->bind_param('i', $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $product = $result->fetch_assoc();
            echo "<h3>Produto encontrado:</h3>";
            echo "<pre>" . print_r($product, true) . "</pre>";
        } else {
            echo "❌ Produto não encontrado na tabela product_list<br>";
        }
    } else {
        echo "❌ Pedido não encontrado com token: " . $token . "<br>";
    }
} else {
    echo "❌ Token não encontrado na URL<br>";
}

// Lista todos os pedidos recentes
echo "<h2>2. Pedidos Recentes:</h2>";
$result = $conn->query("SELECT id, product_id, order_token, total_amount, date_created FROM order_list ORDER BY date_created DESC LIMIT 10");
if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Product ID</th><th>Token</th><th>Total</th><th>Data</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['product_id'] . "</td>";
        echo "<td>" . substr($row['order_token'], 0, 20) . "...</td>";
        echo "<td>R$ " . number_format($row['total_amount'], 2, ',', '.') . "</td>";
        echo "<td>" . $row['date_created'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Nenhum pedido encontrado<br>";
}

// Lista todos os produtos disponíveis
echo "<h2>3. Produtos Disponíveis:</h2>";
$result = $conn->query("SELECT id, name, price, status FROM product_list ORDER BY id");
if ($result->num_rows > 0) {
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Nome</th><th>Preço</th><th>Status</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $status_color = $row['status'] == '1' ? 'green' : 'red';
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['name'] . "</td>";
        echo "<td>R$ " . number_format($row['price'], 2, ',', '.') . "</td>";
        echo "<td style='color: " . $status_color . ";'>" . $row['status'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Nenhum produto encontrado<br>";
}

// Testa a API de busca por token
echo "<h2>4. Teste da API:</h2>";
if (isset($token)) {
    $api_url = '/api/get-product-by-token.php?token=' . urlencode($token);
    echo "URL da API: " . $api_url . "<br>";
    
    // Simula requisição
    ob_start();
    include '../api/get-product-by-token.php';
    $api_response = ob_get_clean();
    
    echo "<h3>Resposta da API:</h3>";
    echo "<pre>" . htmlspecialchars($api_response) . "</pre>";
    
    // Decodifica resposta
    $response_data = json_decode($api_response, true);
    if ($response_data) {
        echo "<h3>Dados decodificados:</h3>";
        echo "<pre>" . print_r($response_data, true) . "</pre>";
    }
}

echo "<h2>5. Informações do Sistema:</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "MySQL Version: " . $conn->server_info . "<br>";
echo "Database: " . DB_NAME . "<br>";
echo "Server: " . DB_SERVER . "<br>";
?>
