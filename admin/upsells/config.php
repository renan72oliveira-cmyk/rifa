<?php
require_once '../settings.php';

// Processar formulário
if ($_POST) {
    $abandonment_rules = json_encode([
        ['min_qty' => intval($_POST['abandonment_qty1']), 'discount' => intval($_POST['abandonment_discount1'])],
        ['min_qty' => intval($_POST['abandonment_qty2']), 'discount' => intval($_POST['abandonment_discount2'])],
        ['min_qty' => intval($_POST['abandonment_qty3']), 'discount' => intval($_POST['abandonment_discount3'])]
    ]);
    
    $post_purchase_rules = json_encode([
        ['min_qty' => intval($_POST['post_qty1']), 'discount' => intval($_POST['post_discount1'])],
        ['min_qty' => intval($_POST['post_qty2']), 'discount' => intval($_POST['post_discount2'])],
        ['min_qty' => intval($_POST['post_qty3']), 'discount' => intval($_POST['post_discount3'])]
    ]);
    
    // Atualizar ou inserir configurações
    $sql = "INSERT INTO upsell_config (id, abandonment_rules, post_purchase_rules, updated_at) 
            VALUES (1, ?, ?, NOW()) 
            ON DUPLICATE KEY UPDATE 
            abandonment_rules = VALUES(abandonment_rules),
            post_purchase_rules = VALUES(post_purchase_rules),
            updated_at = NOW()";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $abandonment_rules, $post_purchase_rules);
    $stmt->execute();
    
    $success = "Configurações salvas com sucesso!";
}

// Buscar configurações atuais
$sql = "SELECT * FROM upsell_config WHERE id = 1";
$result = $conn->query($sql);
$config = $result->num_rows > 0 ? $result->fetch_assoc() : null;

$abandonment_rules = $config ? json_decode($config['abandonment_rules'], true) : [
    ['min_qty' => 50, 'discount' => 20],
    ['min_qty' => 100, 'discount' => 30],
    ['min_qty' => 200, 'discount' => 40]
];

$post_purchase_rules = $config ? json_decode($config['post_purchase_rules'], true) : [
    ['min_qty' => 25, 'discount' => 15],
    ['min_qty' => 50, 'discount' => 25],
    ['min_qty' => 100, 'discount' => 35]
];
?>

<div style="padding: 20px; max-width: 1000px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 style="font-size: 24px; font-weight: bold; color: #333;">Configurar Upsells</h1>
        <div style="display: flex; gap: 10px;">
            <a href="index.php" style="background: #6b7280; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none;">
                ← Voltar
            </a>
            <a href="../index.php" style="background: #7c3aed; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none;">
                🏠 Página Principal
            </a>
        </div>
    </div>

    <?php if (isset($success)): ?>
        <div style="background: #d1fae5; color: #065f46; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <?php echo $success; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
            
            <!-- Upsell de Desistência -->
            <div style="background: white; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); padding: 30px;">
                <h2 style="color: #eab308; font-size: 20px; margin-bottom: 20px;">
                    <i class="fa-duotone fa-shopping-cart" style="margin-right: 10px;"></i>
                    Upsell de Desistência
                </h2>
                <p style="color: #6b7280; margin-bottom: 20px;">Configure os descontos para carrinhos abandonados:</p>
                
                <div style="space-y: 15px;">
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Regra 1:</label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="number" name="abandonment_qty1" value="<?php echo $abandonment_rules[0]['min_qty']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1">
                            <span>+ cotas =</span>
                            <input type="number" name="abandonment_discount1" value="<?php echo $abandonment_rules[0]['discount']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1" max="100">
                            <span>% OFF</span>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Regra 2:</label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="number" name="abandonment_qty2" value="<?php echo $abandonment_rules[1]['min_qty']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1">
                            <span>+ cotas =</span>
                            <input type="number" name="abandonment_discount2" value="<?php echo $abandonment_rules[1]['discount']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1" max="100">
                            <span>% OFF</span>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Regra 3:</label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="number" name="abandonment_qty3" value="<?php echo $abandonment_rules[2]['min_qty']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1">
                            <span>+ cotas =</span>
                            <input type="number" name="abandonment_discount3" value="<?php echo $abandonment_rules[2]['discount']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1" max="100">
                            <span>% OFF</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Upsell Pós-Compra -->
            <div style="background: white; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); padding: 30px;">
                <h2 style="color: #3b82f6; font-size: 20px; margin-bottom: 20px;">
                    <i class="fa-duotone fa-gift" style="margin-right: 10px;"></i>
                    Upsell Pós-Compra
                </h2>
                <p style="color: #6b7280; margin-bottom: 20px;">Configure os descontos para compras adicionais:</p>
                
                <div style="space-y: 15px;">
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Regra 1:</label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="number" name="post_qty1" value="<?php echo $post_purchase_rules[0]['min_qty']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1">
                            <span>+ cotas =</span>
                            <input type="number" name="post_discount1" value="<?php echo $post_purchase_rules[0]['discount']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1" max="100">
                            <span>% OFF</span>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Regra 2:</label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="number" name="post_qty2" value="<?php echo $post_purchase_rules[1]['min_qty']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1">
                            <span>+ cotas =</span>
                            <input type="number" name="post_discount2" value="<?php echo $post_purchase_rules[1]['discount']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1" max="100">
                            <span>% OFF</span>
                        </div>
                    </div>
                    
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-weight: bold;">Regra 3:</label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="number" name="post_qty3" value="<?php echo $post_purchase_rules[2]['min_qty']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1">
                            <span>+ cotas =</span>
                            <input type="number" name="post_discount3" value="<?php echo $post_purchase_rules[2]['discount']; ?>" 
                                   style="width: 80px; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" min="1" max="100">
                            <span>% OFF</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <button type="submit" style="background: #7c3aed; color: white; padding: 15px 40px; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer;">
                <i class="fa-duotone fa-save" style="margin-right: 8px;"></i>
                Salvar Configurações
            </button>
        </div>
    </form>
</div>
