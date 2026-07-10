<?php
require_once 'config.php';

$db = new DBConnection();
$conn = $db->conn;

// Parâmetros da URL
$upsellId = intval($_GET['id'] ?? 0);
$upsellType = $_GET['type'] ?? '';
$customerData = json_decode($_GET['customer'] ?? '{}', true);

if (!$upsellId || !$upsellType) {
    header('Location: /');
    exit;
}

// Busca dados do upsell
$sql = "SELECT * FROM upsells WHERE id = ? AND type = ? AND status = 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('is', $upsellId, $upsellType);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: /');
    exit;
}

$upsell = $result->fetch_assoc();
$discountRules = json_decode($upsell['discount_rules'], true);

// Processa formulário de upsell
if ($_POST) {
    $selectedQuantity = intval($_POST['quantity'] ?? 0);
    $selectedDiscount = 0;
    
    // Calcula desconto baseado na quantidade
    foreach ($discountRules as $rule) {
        if ($selectedQuantity >= $rule['min_qty']) {
            $selectedDiscount = $rule['discount'];
        }
    }
    
    // Calcula preço com desconto
    $pricePerQuota = 0.07; // Preço por cota (ajuste conforme necessário)
    $originalPrice = $selectedQuantity * $pricePerQuota;
    $discountAmount = $originalPrice * ($selectedDiscount / 100);
    $finalPrice = $originalPrice - $discountAmount;
    
    // Registra conversão
    $phone = preg_replace('/[^0-9]/', '', $customerData['phone'] ?? '');
    $customerSql = "SELECT id FROM customer_list WHERE phone = ? LIMIT 1";
    $stmt = $conn->prepare($customerSql);
    $stmt->bind_param('s', $phone);
    $stmt->execute();
    $customerResult = $stmt->get_result();
    
    if ($customerResult->num_rows > 0) {
        $customerData = $customerResult->fetch_assoc();
        $customerId = $customerData['id'];
        
        // Atualiza histórico
        $updateSql = "UPDATE upsell_history 
                      SET status = 'converted', 
                          clicked_at = NOW(), 
                          converted_at = NOW(),
                          quantity = ?,
                          discount_applied = ?,
                          original_price = ?,
                          final_price = ?
                      WHERE upsell_id = ? AND customer_id = ? 
                      ORDER BY shown_at DESC LIMIT 1";
        
        $stmt = $conn->prepare($updateSql);
        $stmt->bind_param('idddi', $selectedQuantity, $selectedDiscount, $originalPrice, $finalPrice, $upsellId, $customerId);
        $stmt->execute();
    }
    
    // Redireciona para página de pagamento com desconto
    $paymentUrl = "/compra/?upsell=1&quantity={$selectedQuantity}&discount={$selectedDiscount}&price=" . number_format($finalPrice, 2, '.', '');
    header("Location: {$paymentUrl}");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($upsell['title']); ?> - <?php echo $_settings->info('name'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        
        .upsell-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .upsell-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            max-width: 600px;
            width: 100%;
            overflow: hidden;
        }
        
        .upsell-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .upsell-header h1 {
            margin: 0;
            font-size: 2.5em;
            font-weight: bold;
        }
        
        .upsell-header .subtitle {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 1.2em;
        }
        
        .upsell-body {
            padding: 40px;
        }
        
        .discount-rules {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .discount-rule {
            background: #f8f9fa;
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .discount-rule:hover {
            border-color: #28a745;
            background: #d4edda;
            transform: translateY(-5px);
        }
        
        .discount-rule.selected {
            border-color: #28a745;
            background: #28a745;
            color: white;
        }
        
        .quantity {
            font-size: 1.5em;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .discount {
            font-size: 1.2em;
            color: #28a745;
        }
        
        .discount-rule.selected .discount {
            color: white;
        }
        
        .price-calculation {
            background: #e3f2fd;
            border-radius: 15px;
            padding: 20px;
            margin: 20px 0;
            text-align: center;
        }
        
        .original-price {
            text-decoration: line-through;
            color: #666;
            font-size: 1.1em;
        }
        
        .final-price {
            font-size: 2em;
            font-weight: bold;
            color: #28a745;
            margin: 10px 0;
        }
        
        .savings {
            color: #dc3545;
            font-weight: bold;
        }
        
        .btn-upsell {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
            padding: 15px 40px;
            font-size: 1.3em;
            font-weight: bold;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            margin: 20px 0;
        }
        
        .btn-upsell:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(40, 167, 69, 0.3);
        }
        
        .btn-upsell:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .urgency-timer {
            background: #fff3cd;
            border: 2px solid #ffeaa7;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            margin: 20px 0;
        }
        
        .timer {
            font-size: 2em;
            font-weight: bold;
            color: #856404;
        }
        
        @media (max-width: 768px) {
            .upsell-header h1 {
                font-size: 2em;
            }
            
            .upsell-body {
                padding: 20px;
            }
            
            .discount-rules {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="upsell-container">
        <div class="upsell-card">
            <div class="upsell-header">
                <h1><?php echo htmlspecialchars($upsell['title']); ?></h1>
                <p class="subtitle"><?php echo htmlspecialchars($upsell['description']); ?></p>
            </div>
            
            <div class="upsell-body">
                <h3 class="text-center mb-4">🎯 Escolha sua quantidade e aproveite o desconto!</h3>
                
                <form method="POST" id="upsellForm">
                    <div class="discount-rules">
                        <?php foreach ($discountRules as $index => $rule): ?>
                            <div class="discount-rule" data-quantity="<?php echo $rule['min_qty']; ?>" data-discount="<?php echo $rule['discount']; ?>">
                                <div class="quantity"><?php echo $rule['min_qty']; ?>+ cotas</div>
                                <div class="discount"><?php echo $rule['discount']; ?>% OFF</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="price-calculation" id="priceCalculation" style="display: none;">
                        <div class="original-price" id="originalPrice">R$ 0,00</div>
                        <div class="final-price" id="finalPrice">R$ 0,00</div>
                        <div class="savings" id="savings">Você economiza R$ 0,00!</div>
                    </div>
                    
                    <div class="urgency-timer">
                        <p><i class="fas fa-clock"></i> Oferta válida por tempo limitado!</p>
                        <div class="timer" id="timer">05:00</div>
                    </div>
                    
                    <input type="hidden" name="quantity" id="selectedQuantity" value="">
                    <button type="submit" class="btn-upsell" id="submitBtn" disabled>
                        <i class="fas fa-shopping-cart"></i> <?php echo htmlspecialchars($upsell['button_text']); ?>
                    </button>
                </form>
                
                <div class="text-center mt-4">
                    <a href="/" class="text-muted">Continuar sem desconto</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        const pricePerQuota = 0.07; // Preço por cota
        let selectedQuantity = 0;
        let selectedDiscount = 0;
        let timerInterval;
        
        // Timer de urgência
        function startTimer() {
            let timeLeft = 5 * 60; // 5 minutos
            
            timerInterval = setInterval(() => {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                
                document.getElementById('timer').textContent = 
                    `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                
                if (timeLeft <= 0) {
                    clearInterval(timerInterval);
                    // Redireciona para página inicial
                    window.location.href = '/';
                }
                
                timeLeft--;
            }, 1000);
        }
        
        // Seleção de quantidade/desconto
        document.querySelectorAll('.discount-rule').forEach(rule => {
            rule.addEventListener('click', function() {
                // Remove seleção anterior
                document.querySelectorAll('.discount-rule').forEach(r => r.classList.remove('selected'));
                
                // Seleciona atual
                this.classList.add('selected');
                
                selectedQuantity = parseInt(this.dataset.quantity);
                selectedDiscount = parseInt(this.dataset.discount);
                
                // Atualiza formulário
                document.getElementById('selectedQuantity').value = selectedQuantity;
                
                // Calcula preços
                const originalPrice = selectedQuantity * pricePerQuota;
                const discountAmount = originalPrice * (selectedDiscount / 100);
                const finalPrice = originalPrice - discountAmount;
                
                // Mostra cálculo
                document.getElementById('priceCalculation').style.display = 'block';
                document.getElementById('originalPrice').textContent = `R$ ${originalPrice.toFixed(2).replace('.', ',')}`;
                document.getElementById('finalPrice').textContent = `R$ ${finalPrice.toFixed(2).replace('.', ',')}`;
                document.getElementById('savings').textContent = `Você economiza R$ ${discountAmount.toFixed(2).replace('.', ',')}!`;
                
                // Habilita botão
                document.getElementById('submitBtn').disabled = false;
            });
        });
        
        // Inicia timer quando página carrega
        document.addEventListener('DOMContentLoaded', function() {
            startTimer();
        });
    </script>
</body>
</html>
