<?php
require_once '../settings.php';

echo "<h2>Debug de Salvamento - Sistema de Upsells</h2>";

// Verificar se a tabela existe
$sql = "SHOW TABLES LIKE 'upsell_config'";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    echo "✅ Tabela upsell_config existe<br>";
} else {
    echo "❌ Tabela upsell_config não existe<br>";
    exit;
}

// Verificar dados atuais
$sql = "SELECT * FROM upsell_config WHERE id = 1";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "<h3>Dados atuais:</h3>";
    echo "ID: " . $row['id'] . "<br>";
    echo "Timeout: " . $row['inactivity_timeout'] . "<br>";
    echo "Min Value: " . $row['min_value'] . "<br>";
    echo "WhatsApp: " . $row['whatsapp_modal_enabled'] . "<br>";
    echo "Abandonment: " . $row['abandonment_modal_enabled'] . "<br>";
    echo "Post Purchase: " . $row['post_purchase_modal_enabled'] . "<br>";
    echo "Updated: " . $row['updated_at'] . "<br>";
} else {
    echo "❌ Nenhum dado encontrado<br>";
}

// Teste de salvamento
if ($_POST) {
    echo "<h3>Teste de Salvamento:</h3>";
    echo "Dados recebidos:<br>";
    print_r($_POST);
    
    // Processar regras
    $abandonment_rules = [];
    if (isset($_POST['abandonment_rules'])) {
        foreach ($_POST['abandonment_rules'] as $rule) {
            $abandonment_rules[] = [
                'min_quantity' => intval($rule['min_quantity']),
                'additional_quantity' => intval($rule['additional_quantity']),
                'discount_percent' => intval($rule['discount_percent'])
            ];
        }
    }
    
    $post_purchase_rules = [];
    if (isset($_POST['post_purchase_rules'])) {
        foreach ($_POST['post_purchase_rules'] as $rule) {
            $post_purchase_rules[] = [
                'min_quantity' => intval($rule['min_quantity']),
                'additional_quantity' => intval($rule['additional_quantity']),
                'discount_percent' => intval($rule['discount_percent'])
            ];
        }
    }
    
    echo "<br>Regras processadas:<br>";
    echo "Abandonment: " . json_encode($abandonment_rules) . "<br>";
    echo "Post Purchase: " . json_encode($post_purchase_rules) . "<br>";
    
    // Salvar
    $inactivity_timeout = intval($_POST['inactivity_timeout']) ?: 300;
    $min_value = floatval($_POST['min_value']) ?: 7.00;
    $whatsapp_modal_enabled = isset($_POST['whatsapp_modal_enabled']) ? 1 : 0;
    $abandonment_modal_enabled = isset($_POST['abandonment_modal_enabled']) ? 1 : 0;
    $post_purchase_modal_enabled = isset($_POST['post_purchase_modal_enabled']) ? 1 : 0;
    
    $sql = "INSERT INTO upsell_config (
        id, 
        abandonment_rules, 
        post_purchase_rules, 
        inactivity_timeout,
        min_value,
        whatsapp_modal_enabled,
        abandonment_modal_enabled,
        post_purchase_modal_enabled,
        updated_at
    ) VALUES (1, ?, ?, ?, ?, ?, ?, ?, NOW()) 
    ON DUPLICATE KEY UPDATE 
        abandonment_rules = VALUES(abandonment_rules),
        post_purchase_rules = VALUES(post_purchase_rules),
        inactivity_timeout = VALUES(inactivity_timeout),
        min_value = VALUES(min_value),
        whatsapp_modal_enabled = VALUES(whatsapp_modal_enabled),
        abandonment_modal_enabled = VALUES(abandonment_modal_enabled),
        post_purchase_modal_enabled = VALUES(post_purchase_modal_enabled),
        updated_at = NOW()";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('ssiddddd', 
            json_encode($abandonment_rules), 
            json_encode($post_purchase_rules),
            $inactivity_timeout,
            $min_value,
            $whatsapp_modal_enabled,
            $abandonment_modal_enabled,
            $post_purchase_modal_enabled
        );
        
        if ($stmt->execute()) {
            echo "✅ Salvamento bem-sucedido!<br>";
        } else {
            echo "❌ Erro no salvamento: " . $stmt->error . "<br>";
        }
    } else {
        echo "❌ Erro ao preparar SQL: " . $conn->error . "<br>";
    }
}

echo "<h3>Formulário de Teste:</h3>";
echo "<form method='POST'>";
echo "<input type='number' name='inactivity_timeout' value='300' placeholder='Timeout'><br><br>";
echo "<input type='number' name='min_value' value='7.00' step='0.01' placeholder='Min Value'><br><br>";
echo "<input type='checkbox' name='whatsapp_modal_enabled' value='1' checked> WhatsApp<br><br>";
echo "<input type='checkbox' name='abandonment_modal_enabled' value='1' checked> Abandonment<br><br>";
echo "<input type='checkbox' name='post_purchase_modal_enabled' value='1' checked> Post Purchase<br><br>";
echo "<input type='hidden' name='abandonment_rules[0][min_quantity]' value='1'>";
echo "<input type='hidden' name='abandonment_rules[0][additional_quantity]' value='2'>";
echo "<input type='hidden' name='abandonment_rules[0][discount_percent]' value='20'>";
echo "<input type='hidden' name='post_purchase_rules[0][min_quantity]' value='1'>";
echo "<input type='hidden' name='post_purchase_rules[0][additional_quantity]' value='2'>";
echo "<input type='hidden' name='post_purchase_rules[0][discount_percent]' value='20'>";
echo "<button type='submit'>Testar Salvamento</button>";
echo "</form>";
?>
