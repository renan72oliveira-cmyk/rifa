<?php
/**
 * Teste específico da API upsell-simple
 */

echo "<h1>Teste da API Upsell Simple</h1>";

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
include '../api/upsell-simple.php';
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
curl_setopt($ch, CURLOPT_URL, "http://" . $_SERVER['HTTP_HOST'] . "/api/upsell-simple.php");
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
    'generatePixCode'
];

foreach ($functions_to_check as $func) {
    if (function_exists($func)) {
        echo "<p style='color: green;'>✅ Função $func existe</p>";
    } else {
        echo "<p style='color: red;'>❌ Função $func não existe</p>";
    }
}

?>
