<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔧 TESTE BÁSICO - DEBUG UPSELL</h1>";

echo "<h2>🔍 Testando arquivos básicos...</h2>";

try {
    echo "<p>1. Testando initialize.php...</p>";
    require_once('../../initialize.php');
    echo "<p style='color: green;'>✅ initialize.php carregado!</p>";
    
    echo "<p>2. Testando Connection.php...</p>";
    require_once('../../class/Connection.php');
    echo "<p style='color: green;'>✅ Connection.php carregado!</p>";
    
    echo "<p>3. Testando System.php...</p>";
    require_once('../../class/System.php');
    echo "<p style='color: green;'>✅ System.php carregado!</p>";
    
    echo "<p>4. Testando settings.php...</p>";
    require_once('../../settings.php');
    echo "<p style='color: green;'>✅ settings.php carregado!</p>";
    
    echo "<p>5. Testando $_settings global...</p>";
    global $_settings;
    if (isset($_settings)) {
        echo "<p style='color: green;'>✅ $_settings está definido!</p>";
        echo "<p>Tipo: " . get_class($_settings) . "</p>";
        
        // Testar métodos do $_settings
        echo "<p>6. Testando userdata...</p>";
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
    
    echo "<p>7. Testando Upsell.php...</p>";
    require_once('../../class/Upsell.php');
    echo "<p style='color: green;'>✅ Upsell.php carregado!</p>";
    
    echo "<p>8. Testando instância...</p>";
    $upsell = new Upsell();
    echo "<p style='color: green;'>✅ Instância criada!</p>";
    
    echo "<p>9. Testando método...</p>";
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
