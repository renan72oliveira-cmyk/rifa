<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h1>🔧 TESTE DEBUG UPSELL - ERRO 500</h1>";

// Simular dados POST
$_POST = [
    'abandonment_rules' => [
        [
            'min_quantity' => '5',
            'additional_quantity' => '2',
            'discount_percent' => '20'
        ]
    ],
    'post_purchase_rules' => [
        [
            'min_quantity' => '3',
            'additional_quantity' => '1',
            'discount_percent' => '15'
        ]
    ],
    'inactivity_timeout' => '300',
    'min_value' => '7.00',
    'whatsapp_modal_enabled' => '1',
    'abandonment_modal_enabled' => '1',
    'post_purchase_modal_enabled' => '1'
];

// Simular sessão (sem session_start para evitar conflito)
if (!isset($_SESSION)) {
    session_start();
}
$_SESSION['userdata'] = [
    'firstname' => 'Admin',
    'type' => '1'
];

echo "<h2>📋 Dados POST simulados:</h2>";
echo "<pre>" . print_r($_POST, true) . "</pre>";

echo "<h2>📋 Dados SESSION simulados:</h2>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

echo "<h2>🔍 Testando inclusão de arquivos...</h2>";

try {
    echo "<p>1. Testando settings.php...</p>";
    if (file_exists('../../settings.php')) {
        require_once('../../settings.php');
        echo "<p style='color: green;'>✅ settings.php carregado!</p>";
    } else {
        echo "<p style='color: red;'>❌ settings.php não encontrado!</p>";
    }
    
    echo "<p>2. Testando System.php...</p>";
    if (file_exists('../../class/System.php')) {
        require_once('../../class/System.php');
        echo "<p style='color: green;'>✅ System.php carregado!</p>";
    } else {
        echo "<p style='color: red;'>❌ System.php não encontrado!</p>";
    }
    
    echo "<p>3. Testando DBConnection...</p>";
    if (file_exists('../../class/Connection.php')) {
        require_once('../../class/Connection.php');
        echo "<p style='color: green;'>✅ Connection.php carregado!</p>";
    } else {
        echo "<p style='color: red;'>❌ Connection.php não encontrado!</p>";
    }
    
    echo "<p>4. Testando $_settings global...</p>";
    global $_settings;
    if (isset($_settings)) {
        echo "<p style='color: green;'>✅ $_settings está definido!</p>";
        echo "<p>Tipo: " . get_class($_settings) . "</p>";
    } else {
        echo "<p style='color: red;'>❌ $_settings não está definido!</p>";
        echo "<p>Tentando criar instância...</p>";
        $_settings = new System();
        $_settings->load_system_info();
        echo "<p style='color: green;'>✅ $_settings criado!</p>";
    }
    
    echo "<p>5. Testando Upsell.php...</p>";
    if (file_exists('../../class/Upsell.php')) {
        require_once('../../class/Upsell.php');
        echo "<p style='color: green;'>✅ Upsell.php carregado!</p>";
    } else {
        echo "<p style='color: red;'>❌ Upsell.php não encontrado!</p>";
    }
    
    echo "<p>6. Testando instância da classe...</p>";
    $upsell = new Upsell();
    echo "<p style='color: green;'>✅ Instância criada!</p>";
    
    echo "<p>7. Testando método update_upsell_config...</p>";
    $result = $upsell->update_upsell_config();
    echo "<p style='color: green;'>✅ Método executado!</p>";
    
    echo "<h3>📊 Resultado:</h3>";
    echo "<pre>" . $result . "</pre>";
    
    $decoded = json_decode($result, true);
    if ($decoded && $decoded['status'] == 'success') {
        echo "<p style='color: green;'>✅ Configurações salvas com sucesso!</p>";
    } else {
        echo "<p style='color: red;'>❌ Erro: " . ($decoded['msg'] ?? 'Resposta inválida') . "</p>";
        if (isset($decoded['debug'])) {
            echo "<h4>🔍 Debug Info:</h4>";
            echo "<pre>" . print_r($decoded['debug'], true) . "</pre>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Erro: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
} catch (Error $e) {
    echo "<p style='color: red;'>❌ Erro Fatal: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<h2>🔍 Informações do Sistema:</h2>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Error Reporting: " . error_reporting() . "</p>";
echo "<p>Display Errors: " . ini_get('display_errors') . "</p>";
echo "<p>Log Errors: " . ini_get('log_errors') . "</p>";
echo "<p>Error Log: " . ini_get('error_log') . "</p>";

echo "<h2>🔍 Verificando arquivos:</h2>";
$files_to_check = [
    '../../settings.php',
    '../../class/System.php',
    '../../class/Connection.php',
    '../../class/Upsell.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✅ $file existe</p>";
    } else {
        echo "<p style='color: red;'>❌ $file não existe</p>";
    }
}
?>
