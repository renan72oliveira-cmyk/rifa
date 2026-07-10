<?php
require_once '../settings.php';

echo "<h2>Teste de Salvamento - Sistema de Upsells</h2>";

// Testar conexão com banco
echo "<h3>1. Teste de Conexão:</h3>";
if ($conn) {
    echo "✅ Conexão com banco de dados OK<br>";
} else {
    echo "❌ Erro na conexão com banco de dados<br>";
    exit;
}

// Verificar se a tabela existe
echo "<h3>2. Teste da Tabela:</h3>";
$sql = "SHOW TABLES LIKE 'upsell_config'";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    echo "✅ Tabela upsell_config existe<br>";
} else {
    echo "❌ Tabela upsell_config não existe<br>";
    // Criar tabela
    $sql = "CREATE TABLE IF NOT EXISTS upsell_config (
        id INT PRIMARY KEY AUTO_INCREMENT,
        abandonment_rules TEXT,
        post_purchase_rules TEXT,
        inactivity_timeout INT DEFAULT 300,
        min_value DECIMAL(10,2) DEFAULT 7.00,
        whatsapp_modal_enabled TINYINT(1) DEFAULT 1,
        abandonment_modal_enabled TINYINT(1) DEFAULT 1,
        post_purchase_modal_enabled TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    if ($conn->query($sql)) {
        echo "✅ Tabela criada com sucesso<br>";
    } else {
        echo "❌ Erro ao criar tabela: " . $conn->error . "<br>";
    }
}

// Testar inserção de dados
echo "<h3>3. Teste de Inserção:</h3>";
$test_rules = [
    ['min_quantity' => 1, 'additional_quantity' => 2, 'discount_percent' => 20]
];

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
if (!$stmt) {
    echo "❌ Erro ao preparar SQL: " . $conn->error . "<br>";
} else {
    $stmt->bind_param('ssiddddd', 
        json_encode($test_rules), 
        json_encode($test_rules),
        300,
        7.00,
        1,
        1,
        1
    );
    
    if ($stmt->execute()) {
        echo "✅ Dados inseridos com sucesso<br>";
    } else {
        echo "❌ Erro ao executar SQL: " . $stmt->error . "<br>";
    }
}

// Verificar dados salvos
echo "<h3>4. Verificação dos Dados:</h3>";
$sql = "SELECT * FROM upsell_config WHERE id = 1";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    echo "✅ Dados encontrados:<br>";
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

echo "<h3>5. Teste de Formulário:</h3>";
echo "<form method='POST' action='test_save.php'>";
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

// Processar teste de formulário
if ($_POST) {
    echo "<h3>6. Resultado do Teste:</h3>";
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
            echo "✅ Teste de salvamento bem-sucedido!<br>";
        } else {
            echo "❌ Erro no salvamento: " . $stmt->error . "<br>";
        }
    } else {
        echo "❌ Erro ao preparar SQL: " . $conn->error . "<br>";
    }
}
?>
