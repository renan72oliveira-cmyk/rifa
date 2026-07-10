<?php
/**
 * Teste da API de busca por token
 */

require_once '../settings.php';

echo "<h1>Teste da API de Token</h1>";

$token = 'b15e79a8e01b385c5fc567f859c073ec';

echo "<h2>Token sendo testado: " . $token . "</h2>";

// Teste 1: Verificar se o token existe na tabela order_list
echo "<h3>1. Verificando se token existe na tabela order_list:</h3>";
$stmt = $conn->prepare("SELECT id, customer_id, product_id, order_token, total_amount, date_created FROM order_list WHERE order_token = ?");
$stmt->bind_param('s', $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $order = $result->fetch_assoc();
    echo "<p style='color: green;'>✅ Token encontrado!</p>";
    echo "<pre>";
    print_r($order);
    echo "</pre>";
    
    echo "<h3>2. Product ID encontrado: " . $order['product_id'] . "</h3>";
    
    // Teste 2: Verificar se o produto existe
    echo "<h3>3. Verificando se produto existe:</h3>";
    $stmt2 = $conn->prepare("SELECT id, name, price, status FROM product_list WHERE id = ?");
    $stmt2->bind_param('i', $order['product_id']);
    $stmt2->execute();
    $result2 = $stmt2->get_result();
    
    if ($result2->num_rows > 0) {
        $product = $result2->fetch_assoc();
        echo "<p style='color: green;'>✅ Produto encontrado!</p>";
        echo "<pre>";
        print_r($product);
        echo "</pre>";
    } else {
        echo "<p style='color: red;'>❌ Produto não encontrado!</p>";
    }
    
} else {
    echo "<p style='color: red;'>❌ Token não encontrado!</p>";
    
    // Mostrar alguns tokens existentes para debug
    echo "<h3>Tokens existentes (últimos 5):</h3>";
    $debug_result = $conn->query("SELECT order_token, product_id, date_created FROM order_list ORDER BY id DESC LIMIT 5");
    echo "<table border='1'>";
    echo "<tr><th>Token</th><th>Product ID</th><th>Data</th></tr>";
    while ($row = $debug_result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['order_token'] . "</td>";
        echo "<td>" . $row['product_id'] . "</td>";
        echo "<td>" . $row['date_created'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Teste 3: Simular chamada da API
echo "<h3>4. Testando API diretamente:</h3>";
$api_url = "http://" . $_SERVER['HTTP_HOST'] . "/api/get-product-by-token.php?token=" . urlencode($token);
echo "<p>URL da API: <a href='$api_url' target='_blank'>$api_url</a></p>";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$api_response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p>Status HTTP: $http_code</p>";
echo "<p>Resposta da API:</p>";
echo "<pre>" . htmlspecialchars($api_response) . "</pre>";

// Teste 4: Verificar estrutura da tabela
echo "<h3>5. Estrutura da tabela order_list:</h3>";
$structure = $conn->query("DESCRIBE order_list");
echo "<table border='1'>";
echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
while ($row = $structure->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $row['Field'] . "</td>";
    echo "<td>" . $row['Type'] . "</td>";
    echo "<td>" . $row['Null'] . "</td>";
    echo "<td>" . $row['Key'] . "</td>";
    echo "<td>" . $row['Default'] . "</td>";
    echo "<td>" . $row['Extra'] . "</td>";
    echo "</tr>";
}
echo "</table>";

?>
