<?php
require_once '../settings.php';

// Verificar se a tabela existe, se não existir, criar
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

$conn->query($sql);

// Verificar se veio de um redirecionamento de sucesso
if (isset($_GET['success'])) {
    $success = "Configurações salvas com sucesso!";
}

// Buscar configurações atuais
$sql = "SELECT * FROM upsell_config WHERE id = 1";
$result = $conn->query($sql);
$config = $result->num_rows > 0 ? $result->fetch_assoc() : null;

// Configurações padrão
$abandonment_rules = $config ? json_decode($config['abandonment_rules'], true) : [
    ['min_quantity' => 50, 'additional_quantity' => 100, 'discount_percent' => 20],
    ['min_quantity' => 100, 'additional_quantity' => 150, 'discount_percent' => 30],
    ['min_quantity' => 200, 'additional_quantity' => 200, 'discount_percent' => 40]
];

$post_purchase_rules = $config ? json_decode($config['post_purchase_rules'], true) : [
    ['min_quantity' => 25, 'additional_quantity' => 50, 'discount_percent' => 15],
    ['min_quantity' => 50, 'additional_quantity' => 100, 'discount_percent' => 25],
    ['min_quantity' => 100, 'additional_quantity' => 150, 'discount_percent' => 35]
];

$inactivity_timeout = $config['inactivity_timeout'] ?? 300;
$min_value = $config['min_value'] ?? 7.00;
$whatsapp_modal_enabled = $config['whatsapp_modal_enabled'] ?? 1;
$abandonment_modal_enabled = $config['abandonment_modal_enabled'] ?? 1;
$post_purchase_modal_enabled = $config['post_purchase_modal_enabled'] ?? 1;
?>

<style>
        .active-tab{border-bottom:none!important}
        .can-toggle{position:relative;margin-bottom:20px}
        .can-toggle *,.can-toggle :after,.can-toggle :before{box-sizing:border-box}
        .can-toggle input[type=checkbox]{opacity:0;position:absolute;top:0;left:0}
        .can-toggle input[type=checkbox]:checked~label .can-toggle__switch:before{content:attr(data-unchecked);left:0}
        .can-toggle label{cursor:pointer;-webkit-user-select:none;-moz-user-select:none;-ms-user-select:none;user-select:none;position:relative;display:flex;align-items:center;font-size:14px}
        .can-toggle label .can-toggle__switch{position:relative;transition:background-color .3s cubic-bezier(0, 1, .5, 1);background:#848484;height:36px;flex:0 0 134px;border-radius:4px}
        .can-toggle label .can-toggle__switch:before{content:attr(data-checked);position:absolute;top:0;text-transform:uppercase;text-align:center;color:rgba(255,255,255,.5);left:67px;font-size:12px;line-height:36px;width:67px;padding:0 12px}
        .can-toggle label .can-toggle__switch:after{content:attr(data-unchecked);position:absolute;z-index:5;text-transform:uppercase;text-align:center;background:#fff;transform:translate3d(0,0,0);transition:transform .3s cubic-bezier(0, 1, .5, 1);color:#777;top:2px;left:2px;border-radius:2px;width:65px;line-height:32px;font-size:12px}
        .can-toggle input[type=checkbox]:focus~label .can-toggle__switch,.can-toggle input[type=checkbox]:hover~label .can-toggle__switch{background-color:#777}
        .can-toggle input[type=checkbox]:focus~label .can-toggle__switch:after,.can-toggle input[type=checkbox]:hover~label .can-toggle__switch:after{color:#5e5e5e;box-shadow:0 3px 3px rgba(0,0,0,.4)}
        .can-toggle input[type=checkbox]:hover~label{color:#6a6a6a}
        .can-toggle input[type=checkbox]:checked~label:hover{color:#55bc49}
        .can-toggle input[type=checkbox]:checked~label .can-toggle__switch{background-color:#70c767}
        .can-toggle input[type=checkbox]:checked~label .can-toggle__switch:after{content:attr(data-checked);color:#4fb743;transform:translate3d(65px,0,0)}
        .can-toggle input[type=checkbox]:checked:focus~label .can-toggle__switch,.can-toggle input[type=checkbox]:checked:hover~label .can-toggle__switch{background-color:#5fc054}
        .can-toggle input[type=checkbox]:checked:focus~label .can-toggle__switch:after,.can-toggle input[type=checkbox]:checked:hover~label .can-toggle__switch:after{color:#47a43d;box-shadow:0 3px 3px rgba(0,0,0,.4)}
        .can-toggle label .can-toggle__switch:hover:after{box-shadow:0 3px 3px rgba(0,0,0,.4)}
        @media all and (max-width:40em){#tabs{flex-wrap:wrap}#tabs .mr-1{margin-bottom:15px}}
        .upsell-rules-container{border:1px solid #e2e8f0;border-radius:8px;padding:16px;background:#f8fafc}
        .upsell-rule-item{display:flex;gap:12px;align-items:end;margin-bottom:16px;padding:12px;background:white;border-radius:6px;border:1px solid #e2e8f0}
        .upsell-rule-item:last-child{margin-bottom:0}
        .upsell-rule-input{flex:1;padding:8px 10px;border:1px solid #d1d5db;border-radius:4px;font-size:14px}
        .upsell-rule-label{font-size:12px;color:#6b7280;font-weight:500;margin-bottom:4px}
        .upsell-btn-add-rule{background:#10b981;color:white;border:none;padding:8px 16px;border-radius:6px;font-size:14px;font-weight:500;cursor:pointer;display:flex;align-items:center;gap:6px;margin-top:12px}
        .upsell-btn-remove-rule{background:#ef4444;color:white;border:none;padding:6px 10px;border-radius:4px;font-size:12px;cursor:pointer;display:flex;align-items:center;justify-content:center}
        .upsell-btn-submit{background:#7c3aed;color:white;border:none;padding:16px 32px;border-radius:8px;font-size:16px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:10px;margin:32px auto 0;transition:all 0.2s}
        .upsell-btn-submit:hover{background:#6d28d9;transform:translateY(-1px);box-shadow:0 4px 12px rgba(124, 58, 237, 0.3)}
        .upsell-overview-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;margin-bottom:30px;width:100%}
        .upsell-overview-card{background:white;border-radius:12px;padding:30px;text-align:center;box-shadow:0 1px 3px rgba(0,0,0,0.1);transition:transform 0.2s;width:100%}
        .upsell-overview-card:hover{transform:translateY(-2px)}
        .upsell-overview-card.abandonment{background:linear-gradient(135deg,#eab308 0%,#f59e0b 100%);color:white}
        .upsell-overview-card.post-purchase{background:linear-gradient(135deg,#3b82f6 0%,#2563eb 100%);color:white}
        .upsell-overview-card i{font-size:32px;margin-bottom:15px}
        .upsell-overview-card h3{font-size:18px;font-weight:bold;margin-bottom:10px}
        .upsell-overview-card p{font-size:14px;opacity:0.9}
        .upsell-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;width:100%}
        .upsell-card{background:white;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,0.1);overflow:hidden;width:100%}
        .upsell-card-header{padding:20px 24px;border-bottom:1px solid #e2e8f0;background:#f8fafc;width:100%}
        .upsell-card-title{font-size:18px;font-weight:600;color:#1e293b;display:flex;align-items:center;gap:10px}
        .upsell-card-body{padding:24px;width:100%}
        .upsell-form-group{margin-bottom:20px;width:100%}
        .upsell-form-label{display:block;margin-bottom:8px;font-weight:600;color:#374151}
        .upsell-form-input{width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:6px;font-size:14px;transition:border-color 0.2s}
        .upsell-form-input:focus{outline:none;border-color:#7c3aed;box-shadow:0 0 0 3px rgba(124, 58, 237, 0.1)}
        .upsell-settings-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:24px;margin-bottom:24px;width:100%}
        .upsell-checkbox-group{display:flex;align-items:center;gap:8px;width:100%}
        .upsell-checkbox{width:18px;height:18px;accent-color:#7c3aed}
        .upsell-info-box{background:#f0f9ff;border:1px solid #0ea5e9;border-radius:8px;padding:16px;margin-top:24px;width:100%}
        .upsell-info-box h3{color:#0c4a6e;margin-bottom:8px;font-size:16px}
        .upsell-info-box p{color:#0369a1;font-size:14px;margin-bottom:4px}
        .upsell-rules-container{border:1px solid #e2e8f0;border-radius:8px;padding:16px;background:#f8fafc;width:100%}
        .upsell-rule-item{display:flex;gap:12px;align-items:end;margin-bottom:16px;padding:12px;background:white;border-radius:6px;border:1px solid #e2e8f0;width:100%}
        .upsell-btn-submit{background:#7c3aed;color:white;border:none;padding:16px 32px;border-radius:8px;font-size:16px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:10px;margin:32px auto 0;transition:all 0.2s;width:100%;max-width:400px}
        @media (max-width:768px){.upsell-form-grid{grid-template-columns:1fr}.upsell-overview-cards{grid-template-columns:1fr}.upsell-settings-grid{grid-template-columns:1fr}.upsell-rule-item{flex-direction:column;align-items:stretch}}
    </style>
<main class="h-full pb-16 overflow-y-auto">
    <div class="container px-6 mx-auto grid" style="width: 100%; max-width: none;">
        <div class="px-4 py-3 mb-8 bg-white rounded-lg shadow-md dark:bg-gray-800" style="width: 100%;">
            <?php if (isset($success)): ?>
                <div class="alert alert-success mb-4" style="background: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error mb-4" style="background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 15px; border-radius: 4px; margin-bottom: 20px;">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Cards de Visão Geral -->
            <div class="upsell-overview-cards">
                <div class="upsell-overview-card abandonment">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>Upsell de Desistência</h3>
                    <p>Aparece quando usuários param de interagir por <?php echo $inactivity_timeout; ?> segundos</p>
                </div>
                <div class="upsell-overview-card post-purchase">
                    <i class="fas fa-gift"></i>
                    <h3>Upsell Pós-Compra</h3>
                    <p>Aparece após fechar o modal do WhatsApp</p>
                </div>
            </div>

            <form method="POST" id="upsellConfigForm" style="width: 100%;">
                <!-- Configurações Gerais -->
                <div class="upsell-card">
                    <div class="upsell-card-header">
                        <h2 class="upsell-card-title">
                            <i class="fas fa-sliders-h" style="color: #7c3aed;"></i>
                            Configurações Gerais
                        </h2>
                    </div>
                    <div class="upsell-card-body">
                        <div class="upsell-settings-grid">
                            <div class="upsell-form-group">
                                <label class="upsell-form-label">Tempo de Inatividade (segundos)</label>
                                <input type="number" name="inactivity_timeout" value="<?php echo $inactivity_timeout; ?>" 
                                       class="upsell-form-input" min="10" max="3600" required>
                                <small style="color: #6b7280; font-size: 12px;">Tempo para mostrar modal de desistência</small>
                            </div>
                            
                            <div class="upsell-form-group">
                                <label class="upsell-form-label">Valor Mínimo do Upsell (R$)</label>
                                <input type="number" name="min_value" value="<?php echo $min_value; ?>" 
                                       class="upsell-form-input" min="1" max="100" step="0.01" required>
                                <small style="color: #6b7280; font-size: 12px;">Valor mínimo garantido para upsells</small>
                            </div>
                        </div>
                        
                        <div class="upsell-settings-grid">
                            <div class="upsell-checkbox-group">
                                <input type="checkbox" name="whatsapp_modal_enabled" value="1" 
                                       class="upsell-checkbox" <?php echo $whatsapp_modal_enabled ? 'checked' : ''; ?>>
                                <label class="upsell-form-label">Modal do WhatsApp Habilitado</label>
                            </div>
                            
                            <div class="upsell-checkbox-group">
                                <input type="checkbox" name="abandonment_modal_enabled" value="1" 
                                       class="upsell-checkbox" <?php echo $abandonment_modal_enabled ? 'checked' : ''; ?>>
                                <label class="upsell-form-label">Modal de Desistência Habilitado</label>
                            </div>
                            
                            <div class="upsell-checkbox-group">
                                <input type="checkbox" name="post_purchase_modal_enabled" value="1" 
                                       class="upsell-checkbox" <?php echo $post_purchase_modal_enabled ? 'checked' : ''; ?>>
                                <label class="upsell-form-label">Modal Pós-Compra Habilitado</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="upsell-form-grid" style="margin-top: 24px;">
                    <!-- Regras de Desistência -->
                    <div class="upsell-card">
                        <div class="upsell-card-header">
                            <h2 class="upsell-card-title">
                                <i class="fas fa-shopping-cart" style="color: #eab308;"></i>
                                Regras de Desistência
                            </h2>
                        </div>
                        <div class="upsell-card-body">
                            <p style="color: #6b7280; margin-bottom: 20px;">
                                Configure os descontos que aparecem quando usuários param de interagir na página:
                            </p>
                            
                            <div class="upsell-rules-container" id="abandonmentRules">
                                <?php foreach ($abandonment_rules as $index => $rule): ?>
                                    <div class="upsell-rule-item">
                                        <div style="flex: 1;">
                                            <div class="upsell-rule-label">Quantidade Mínima</div>
                                            <input type="number" name="abandonment_rules[<?php echo $index; ?>][min_quantity]" 
                                                   value="<?php echo $rule['min_quantity']; ?>" class="upsell-rule-input" min="1" required>
                                        </div>
                                        <div style="flex: 1;">
                                            <div class="upsell-rule-label">Quantidade Adicional</div>
                                            <input type="number" name="abandonment_rules[<?php echo $index; ?>][additional_quantity]" 
                                                   value="<?php echo $rule['additional_quantity']; ?>" class="upsell-rule-input" min="1" required>
                                        </div>
                                        <div style="flex: 1;">
                                            <div class="upsell-rule-label">Desconto (%)</div>
                                            <input type="number" name="abandonment_rules[<?php echo $index; ?>][discount_percent]" 
                                                   value="<?php echo $rule['discount_percent']; ?>" class="upsell-rule-input" min="0" max="100" required>
                                        </div>
                                        <button type="button" class="upsell-btn-remove-rule" onclick="removeRule(this, 'abandonment')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <button type="button" class="upsell-btn-add-rule" onclick="addRule('abandonment')">
                                <i class="fas fa-plus"></i> Adicionar Regra
                            </button>
                        </div>
                    </div>

                    <!-- Regras Pós-Compra -->
                    <div class="upsell-card">
                        <div class="upsell-card-header">
                            <h2 class="upsell-card-title">
                                <i class="fas fa-gift" style="color: #3b82f6;"></i>
                                Regras Pós-Compra
                            </h2>
                        </div>
                        <div class="upsell-card-body">
                            <p style="color: #6b7280; margin-bottom: 20px;">
                                Configure os descontos que aparecem após o usuário fechar o modal do WhatsApp:
                            </p>
                            
                            <div class="upsell-rules-container" id="postPurchaseRules">
                                <?php foreach ($post_purchase_rules as $index => $rule): ?>
                                    <div class="upsell-rule-item">
                                        <div style="flex: 1;">
                                            <div class="upsell-rule-label">Quantidade Mínima</div>
                                            <input type="number" name="post_purchase_rules[<?php echo $index; ?>][min_quantity]" 
                                                   value="<?php echo $rule['min_quantity']; ?>" class="upsell-rule-input" min="1" required>
                                        </div>
                                        <div style="flex: 1;">
                                            <div class="upsell-rule-label">Quantidade Adicional</div>
                                            <input type="number" name="post_purchase_rules[<?php echo $index; ?>][additional_quantity]" 
                                                   value="<?php echo $rule['additional_quantity']; ?>" class="upsell-rule-input" min="1" required>
                                        </div>
                                        <div style="flex: 1;">
                                            <div class="upsell-rule-label">Desconto (%)</div>
                                            <input type="number" name="post_purchase_rules[<?php echo $index; ?>][discount_percent]" 
                                                   value="<?php echo $rule['discount_percent']; ?>" class="upsell-rule-input" min="0" max="100" required>
                                        </div>
                                        <button type="button" class="upsell-btn-remove-rule" onclick="removeRule(this, 'postPurchase')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <button type="button" class="upsell-btn-add-rule" onclick="addRule('postPurchase')">
                                <i class="fas fa-plus"></i> Adicionar Regra
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="upsell-btn-submit">
                    <i class="fas fa-save"></i> Salvar Todas as Configurações
                </button>
            </form>

            <div class="upsell-info-box">
                <h3><i class="fas fa-info-circle"></i> Como Funciona:</h3>
                <p><strong>Regras de Desistência:</strong> Aparecem quando usuários param de interagir por X segundos</p>
                <p><strong>Regras Pós-Compra:</strong> Aparecem após fechar o modal do WhatsApp</p>
                <p><strong>Valor Mínimo:</strong> Garante que upsells nunca sejam menores que R$ X,00</p>
                <p><strong>Quantidade Mínima:</strong> Quantidade de cotas que usuário deve ter para ver a oferta</p>
                <p><strong>Quantidade Adicional:</strong> Quantidade de cotas extras oferecidas</p>
                <p><strong>Desconto:</strong> Percentual de desconto aplicado na oferta</p>
            </div>
        </div>
    </div>
</main>

<script>
        function addRule(type) {
            const container = document.getElementById(type + 'Rules');
            const ruleCount = container.children.length;
            
            const ruleDiv = document.createElement('div');
            ruleDiv.className = 'upsell-rule-item';
            const ruleName = type === 'postPurchase' ? 'post_purchase_rules' : `${type}_rules`;
            ruleDiv.innerHTML = `
                <div style="flex: 1;">
                    <div class="upsell-rule-label">Quantidade Mínima</div>
                    <input type="number" name="${ruleName}[${ruleCount}][min_quantity]" 
                           class="upsell-rule-input" min="1" required>
                </div>
                <div style="flex: 1;">
                    <div class="upsell-rule-label">Quantidade Adicional</div>
                    <input type="number" name="${ruleName}[${ruleCount}][additional_quantity]" 
                           class="upsell-rule-input" min="1" required>
                </div>
                <div style="flex: 1;">
                    <div class="upsell-rule-label">Desconto (%)</div>
                    <input type="number" name="${ruleName}[${ruleCount}][discount_percent]" 
                           class="upsell-rule-input" min="0" max="100" required>
                </div>
                <button type="button" class="upsell-btn-remove-rule" onclick="removeRule(this, '${type}')">
                    <i class="fas fa-trash"></i>
                </button>
            `;
            
            container.appendChild(ruleDiv);
        }
        
        function removeRule(button, type) {
            const container = document.getElementById(type + 'Rules');
            if (container.children.length > 1) {
                button.parentElement.remove();
                reindexRules(type);
            } else {
                alert('Deve haver pelo menos uma regra!');
            }
        }
        
        function reindexRules(type) {
            const container = document.getElementById(type + 'Rules');
            const rules = container.querySelectorAll('.upsell-rule-item');
            
            rules.forEach((rule, index) => {
                const inputs = rule.querySelectorAll('input');
                inputs.forEach((input, inputIndex) => {
                    const fieldNames = ['min_quantity', 'additional_quantity', 'discount_percent'];
                    if (type === 'postPurchase') {
                        input.name = `post_purchase_rules[${index}][${fieldNames[inputIndex]}]`;
                    } else {
                        input.name = `${type}_rules[${index}][${fieldNames[inputIndex]}]`;
                    }
                });
            });
        }
        
        // Validação do formulário
        document.getElementById('upsellConfigForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const abandonmentRules = document.getElementById('abandonmentRules').children.length;
            const postPurchaseRules = document.getElementById('postPurchaseRules').children.length;
            
            if (abandonmentRules === 0) {
                alert('Adicione pelo menos uma regra de desistência!');
                return;
            }
            
            if (postPurchaseRules === 0) {
                alert('Adicione pelo menos uma regra pós-compra!');
                return;
            }
            
            // Validar valores mínimos
            const minValue = parseFloat(document.querySelector('input[name="min_value"]').value);
            if (minValue < 1) {
                alert('O valor mínimo deve ser pelo menos R$ 1,00!');
                return;
            }
            
            const inactivityTimeout = parseInt(document.querySelector('input[name="inactivity_timeout"]').value);
            if (inactivityTimeout < 10) {
                alert('O tempo de inatividade deve ser pelo menos 10 segundos!');
                return;
            }
            
            // Debug: Log dos dados do formulário
            console.log('=== DEBUG UPSELL FORM ===');
            console.log('Form data:', new FormData(this));
            
            // Enviar via AJAX
            $.ajax({
                url: _base_url_ + 'class/Upsell.php?action=update_config',
                data: new FormData(this),
                cache: false,
                contentType: false,
                processData: false,
                method: 'POST',
                type: 'POST',
                beforeSend: function() {
                    console.log('=== AJAX REQUEST START ===');
                    console.log('URL:', _base_url_ + 'class/Upsell.php?action=update_config');
                    console.log('Method: POST');
                },
                success: function(resp) {
                    console.log('=== AJAX SUCCESS ===');
                    console.log('Raw response:', resp);
                    console.log('Response type:', typeof resp);
                    console.log('Response length:', resp.length);
                    
                    try {
                        var returnedData = JSON.parse(resp);
                        console.log('Parsed JSON:', returnedData);
                        
                        if (returnedData.status == 'success') {
                            console.log('✅ Success!');
                            alert('Configurações salvas com sucesso!');
                            location.reload();
                        } else {
                            console.log('❌ Error:', returnedData.msg);
                            alert('Erro: ' + returnedData.msg);
                        }
                    } catch (e) {
                        console.log('❌ JSON Parse Error:', e);
                        console.log('Raw response that failed to parse:', resp);
                        alert('Erro ao processar resposta do servidor');
                    }
                },
                error: function(xhr, status, error) {
                    console.log('=== AJAX ERROR ===');
                    console.log('Status:', status);
                    console.log('Error:', error);
                    console.log('XHR status:', xhr.status);
                    console.log('XHR statusText:', xhr.statusText);
                    console.log('XHR responseText:', xhr.responseText);
                    console.log('XHR readyState:', xhr.readyState);
                    
                    alert('Erro de conexão: ' + error + ' (Status: ' + xhr.status + ')');
                },
                complete: function() {
                    console.log('=== AJAX COMPLETE ===');
                }
            });
        });
    </script>