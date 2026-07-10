<?php
/**
 * Teste de conexão com banco de dados
 */

echo "<h1>Teste de Conexão com Banco de Dados</h1>";

try {
    // Usar a mesma configuração de conexão do sistema
    require_once '../initialize.php';
    require_once '../classes/DBConnection.php';
    
    echo "<h2>1. Configurações carregadas:</h2>";
    echo "<p>DB_SERVER: " . DB_SERVER . "</p>";
    echo "<p>DB_USERNAME: " . DB_USERNAME . "</p>";
    echo "<p>DB_NAME: " . DB_NAME . "</p>";
    
    echo "<h2>2. Testando conexão:</h2>";
    $db = new DBConnection();
    $conn = $db->conn;
    
    if ($conn) {
        echo "<p style='color: green;'>✅ Conexão estabelecida com sucesso!</p>";
        
        echo "<h2>3. Testando query na tabela order_list:</h2>";
        $result = $conn->query("SELECT COUNT(*) as total FROM order_list");
        if ($result) {
            $row = $result->fetch_assoc();
            echo "<p>Total de pedidos na tabela order_list: " . $row['total'] . "</p>";
            
            echo "<h2>4. Últimos 3 pedidos:</h2>";
            $result2 = $conn->query("SELECT id, order_token, product_id, total_amount, date_created FROM order_list ORDER BY id DESC LIMIT 3");
            echo "<table border='1'>";
            echo "<tr><th>ID</th><th>Token</th><th>Product ID</th><th>Valor</th><th>Data</th></tr>";
            while ($row = $result2->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . $row['order_token'] . "</td>";
                echo "<td>" . $row['product_id'] . "</td>";
                echo "<td>R$ " . number_format($row['total_amount'], 2, ',', '.') . "</td>";
                echo "<td>" . $row['date_created'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            echo "<h2>5. Testando query específica com token:</h2>";
            $token = 'b15e79a8e01b385c5fc567f859c073ec';
            $stmt = $conn->prepare("SELECT id, customer_id, product_id, order_token, total_amount, date_created FROM order_list WHERE order_token = ?");
            $stmt->bind_param('s', $token);
            $stmt->execute();
            $result3 = $stmt->get_result();
            
            if ($result3->num_rows > 0) {
                $order = $result3->fetch_assoc();
                echo "<p style='color: green;'>✅ Token encontrado!</p>";
                echo "<pre>";
                print_r($order);
                echo "</pre>";
                
                echo "<h2>6. Verificando produto:</h2>";
                $stmt2 = $conn->prepare("SELECT id, name, price, status FROM product_list WHERE id = ?");
                $stmt2->bind_param('i', $order['product_id']);
                $stmt2->execute();
                $result4 = $stmt2->get_result();
                
                if ($result4->num_rows > 0) {
                    $product = $result4->fetch_assoc();
                    echo "<p style='color: green;'>✅ Produto encontrado!</p>";
                    echo "<pre>";
                    print_r($product);
                    echo "</pre>";
                } else {
                    echo "<p style='color: red;'>❌ Produto não encontrado!</p>";
                }
                
            } else {
                echo "<p style='color: red;'>❌ Token não encontrado!</p>";
            }
            
        } else {
            echo "<p style='color: red;'>❌ Erro na query: " . $conn->error . "</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ Falha na conexão!</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erro: " . $e->getMessage() . "</p>";
}

echo "<h2>7. Testando API diretamente:</h2>";
$api_url = "http://" . $_SERVER['HTTP_HOST'] . "/api/get-product-by-token.php?token=b15e79a8e01b385c5fc567f859c073ec";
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

?>
