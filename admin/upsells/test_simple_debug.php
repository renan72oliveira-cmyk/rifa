<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔧 TESTE SIMPLES - DEBUG UPSELL</h1>";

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

// Simular sessão
if (!isset($_SESSION)) {
    session_start();
}
$_SESSION['userdata'] = [
    'firstname' => 'Admin',
    'type' => '1'
];

echo "<h2>📋 Dados POST:</h2>";
echo "<pre>" . print_r($_POST, true) . "</pre>";

echo "<h2>📋 Dados SESSION:</h2>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

echo "<h2>🔍 Testando arquivos...</h2>";

try {
    echo "<p>1. Testando settings.php...</p>";
    require_once('../../settings.php');
    echo "<p style='color: green;'>✅ settings.php carregado!</p>";
    
    echo "<p>2. Testando $_settings global...</p>";
    global $_settings;
    if (isset($_settings)) {
        echo "<p style='color: green;'>✅ $_settings está definido!</p>";
        echo "<p>Tipo: " . get_class($_settings) . "</p>";
        
        // Testar métodos do $_settings
        echo "<p>3. Testando userdata...</p>";
        $firstname = $_settings->userdata('firstname');
        $type = $_settings->userdata('type');
        echo "<p>Firstname: " . $firstname . "</p>";
        echo "<p>Type: " . $type . "</p>";
        
        if ($firstname && $type == 1) {
            echo "<p style='color: green;'>✅ Autorização OK!</p>";
        } else {
            echo "<p style='color: red;'>❌ Problema de autorização!</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ $_settings não está definido!</p>";
    }
    
    echo "<p>4. Testando Upsell.php...</p>";
    require_once('../../class/Upsell.php');
    echo "<p style='color: green;'>✅ Upsell.php carregado!</p>";
    
    echo "<p>5. Testando instância...</p>";
    $upsell = new Upsell();
    echo "<p style='color: green;'>✅ Instância criada!</p>";
    
    echo "<p>6. Testando método...</p>";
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
?>
