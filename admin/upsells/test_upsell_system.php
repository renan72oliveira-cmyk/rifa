<?php
/**
 * Teste da API upsell-system usando métodos do sistema
 */

echo "<h1>Teste da API Upsell System</h1>";

// Simular dados POST
$_POST = [
    'product_id' => '1',
    'quantity' => '190',
    'discount' => '30',
    'cpf' => '',
    'original_quantity' => '190',
    'upsell_type' => 'abandonment'
];

echo "<h2>Dados POST simulados:</h2>";
echo "<pre>";
print_r($_POST);
echo "</pre>";

echo "<h2>Testando API diretamente:</h2>";

// Capturar output da API
ob_start();
include '../api/upsell-system.php';
$api_output = ob_get_clean();

echo "<h3>Resposta da API:</h3>";
echo "<pre>" . htmlspecialchars($api_output) . "</pre>";

// Tentar decodificar JSON
$json_response = json_decode($api_output, true);
if ($json_response) {
    echo "<h3>JSON decodificado:</h3>";
    echo "<pre>";
    print_r($json_response);
    echo "</pre>";
    
    if ($json_response['success']) {
        echo "<p style='color: green;'>✅ API funcionando corretamente!</p>";
        echo "<h4>Dados do pedido criado:</h4>";
        echo "<ul>";
        echo "<li><strong>Order ID:</strong> " . $json_response['data']['order_id'] . "</li>";
        echo "<li><strong>Order Token:</strong> " . $json_response['data']['order_token'] . "</li>";
        echo "<li><strong>Total:</strong> R$ " . number_format($json_response['data']['total_amount'], 2, ',', '.') . "</li>";
        echo "<li><strong>Gateway:</strong> " . $json_response['data']['gateway_used'] . "</li>";
        echo "<li><strong>URL:</strong> <a href='/compra/" . $json_response['data']['order_token'] . "' target='_blank'>/compra/" . $json_response['data']['order_token'] . "</a></li>";
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>❌ API retornou erro: " . $json_response['message'] . "</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Resposta não é JSON válido!</p>";
    echo "<h3>Resposta raw:</h3>";
    echo "<pre>" . htmlspecialchars($api_output) . "</pre>";
}

echo "<h2>Testando com cURL:</h2>";

$post_data = http_build_query($_POST);
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "http://" . $_SERVER['HTTP_HOST'] . "/api/upsell-system.php");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/x-www-form-urlencoded',
    'User-Agent: Test Script'
]);

$curl_response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curl_error = curl_error($ch);
curl_close($ch);

echo "<p>Status HTTP: $http_code</p>";
if ($curl_error) {
    echo "<p style='color: red;'>Erro cURL: $curl_error</p>";
}

echo "<h3>Resposta cURL:</h3>";
echo "<pre>" . htmlspecialchars($curl_response) . "</pre>";

// Tentar decodificar JSON da resposta cURL
$curl_json = json_decode($curl_response, true);
if ($curl_json) {
    echo "<h3>JSON cURL decodificado:</h3>";
    echo "<pre>";
    print_r($curl_json);
    echo "</pre>";
} else {
    echo "<p style='color: red;'>❌ Resposta cURL não é JSON válido!</p>";
}

echo "<h2>Verificação de dependências:</h2>";

// Verificar se arquivos existem
$files_to_check = [
    '../initialize.php',
    '../classes/DBConnection.php',
    '../settings.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✅ $file existe</p>";
    } else {
        echo "<p style='color: red;'>❌ $file não existe</p>";
    }
}

// Verificar se funções existem
$functions_to_check = [
    'uniqidReal',
    'safepay_generate_pix',
    'paggue_generate_pix',
    'pay2m_generate_pix'
];

foreach ($functions_to_check as $func) {
    if (function_exists($func)) {
        echo "<p style='color: green;'>✅ Função $func existe</p>";
    } else {
        echo "<p style='color: red;'>❌ Função $func não existe</p>";
    }
}

echo "<h2>Verificação de gateways ativos:</h2>";

// Verificar configurações de gateway
require_once '../initialize.php';
require_once '../classes/DBConnection.php';
require_once '../settings.php';

$gateways = [
    'safepay' => $_settings->info('safepay'),
    'paggue' => $_settings->info('paggue'),
    'pay2m' => $_settings->info('pay2m'),
    'mercadopago' => $_settings->info('mercadopago'),
    'gerencianet' => $_settings->info('gerencianet')
];

foreach ($gateways as $gateway => $status) {
    if ($status == 1) {
        echo "<p style='color: green;'>✅ Gateway $gateway está ativo</p>";
    } else {
        echo "<p style='color: gray;'>⚪ Gateway $gateway está inativo</p>";
    }
}

?>
