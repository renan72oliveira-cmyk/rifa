<?php
require_once 'config.php';

session_start();

// Verificar se há dados de upsell na sessão
if (!isset($_SESSION['upsell_data'])) {
    header('Location: ' . BASE_URL);
    exit();
}

$upsell_data = $_SESSION['upsell_data'];
$db = new DBConnection();
$conn = $db->conn;

// Buscar dados do upsell
$sql = "SELECT * FROM upsells WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $upsell_data['upsell_id']);
$stmt->execute();
$upsell = $stmt->get_result()->fetch_assoc();

// Buscar dados do produto
$sql = "SELECT * FROM product_list WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $upsell_data['product_id']);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

// Buscar dados do cliente
$sql = "SELECT * FROM customer_list WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $upsell_data['customer_id']);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if (!$upsell || !$product || !$customer) {
    header('Location: ' . BASE_URL);
    exit();
}

// Processar compra
if ($_POST && isset($_POST['action']) && $_POST['action'] == 'purchase') {
    require_once 'classes/UpsellManager.php';
    $upsellManager = new UpsellManager($conn);
    
    // Criar pedido com desconto
    $order_data = [
        'customer_id' => $upsell_data['customer_id'],
        'product_id' => $upsell_data['product_id'],
        'quantity' => $upsell_data['quantity'],
        'total_amount' => $upsell_data['final_price'],
        'discount_percentage' => $upsell_data['discount_percentage'],
        'upsell_id' => $upsell_data['upsell_id']
    ];
    
    // Aqui você integraria com seu sistema de criação de pedidos existente
    // Por exemplo, chamando a função create_order do seu sistema atual
    
    // Marcar upsell como convertido
    $upsellManager->markUpsellConverted(
        $upsell_data['upsell_id'],
        $upsell_data['customer_id'],
        $upsell_data['product_id'],
        $order_id // ID do pedido criado
    );
    
    // Limpar dados da sessão
    unset($_SESSION['upsell_data']);
    
    // Redirecionar para página de sucesso
    header('Location: ' . BASE_URL . 'upsell_success.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($upsell['title']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .upsell-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        .upsell-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 800px;
            margin: 0 auto;
        }
        .upsell-header {
            background: linear-gradient(45deg, #ff6b6b, #ee5a24);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .upsell-body {
            padding: 40px;
        }
        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
        }
        .price-comparison {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .original-price {
            text-decoration: line-through;
            color: #6c757d;
            font-size: 18px;
        }
        .final-price {
            color: #28a745;
            font-size: 28px;
            font-weight: bold;
        }
        .discount-badge {
            background: #dc3545;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }
        .cta-button {
            background: linear-gradient(45deg, #28a745, #20c997);
            border: none;
            padding: 15px 40px;
            font-size: 18px;
            font-weight: bold;
            border-radius: 50px;
            color: white;
            transition: all 0.3s ease;
        }
        .cta-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(40, 167, 69, 0.3);
            color: white;
        }
        .urgency-timer {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin: 20px 0;
        }
        .features-list {
            list-style: none;
            padding: 0;
        }
        .features-list li {
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .features-list li:before {
            content: "✓";
            color: #28a745;
            font-weight: bold;
            margin-right: 10px;
        }
    </style>
</head>
<body>
    <div class="upsell-container">
        <div class="container">
            <div class="upsell-card">
                <div class="upsell-header">
                    <h1><?php echo htmlspecialchars($upsell['title']); ?></h1>
                    <p class="mb-0"><?php echo htmlspecialchars($upsell['description']); ?></p>
                </div>
                
                <div class="upsell-body">
                    <div class="row">
                        <div class="col-md-6">
                            <img src="<?php echo validate_image($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                        </div>
                        
                        <div class="col-md-6">
                            <h2><?php echo htmlspecialchars($product['name']); ?></h2>
                            <p class="text-muted">Quantidade: <strong><?php echo $upsell_data['quantity']; ?> cotas</strong></p>
                            
                            <div class="price-comparison text-center">
                                <div class="mb-2">
                                    <span class="original-price">De: R$ <?php echo number_format($upsell_data['original_price'], 2, ',', '.'); ?></span>
                                </div>
                                <div class="mb-2">
                                    <span class="discount-badge"><?php echo $upsell_data['discount_percentage']; ?>% OFF</span>
                                </div>
                                <div>
                                    <span class="final-price">Por: R$ <?php echo number_format($upsell_data['final_price'], 2, ',', '.'); ?></span>
                                </div>
                                <small class="text-muted">Você economiza R$ <?php echo number_format($upsell_data['original_price'] - $upsell_data['final_price'], 2, ',', '.'); ?>!</small>
                            </div>
                            
                            <div class="urgency-timer">
                                <i class="fas fa-clock"></i>
                                <strong>Oferta válida por <?php echo $upsell['expiry_hours']; ?> horas!</strong>
                                <div id="countdown"></div>
                            </div>
                            
                            <form method="POST" class="text-center">
                                <input type="hidden" name="action" value="purchase">
                                <button type="submit" class="btn cta-button btn-lg">
                                    <i class="fas fa-shopping-cart"></i> <?php echo htmlspecialchars($upsell['button_text']); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-12">
                            <h4>Por que aproveitar esta oferta?</h4>
                            <ul class="features-list">
                                <li>Desconto exclusivo baseado na quantidade de cotas</li>
                                <li>Oferta limitada no tempo</li>
                                <li>Processo de compra seguro e rápido</li>
                                <li>Suporte ao cliente disponível</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="text-center mt-4">
                        <small class="text-muted">
                            Esta oferta é exclusiva para você e não se repetirá. 
                            Não perca esta oportunidade única!
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Countdown timer
        function startCountdown() {
            const expiryHours = <?php echo $upsell['expiry_hours']; ?>;
            const expiryTime = new Date().getTime() + (expiryHours * 60 * 60 * 1000);
            
            const timer = setInterval(function() {
                const now = new Date().getTime();
                const distance = expiryTime - now;
                
                if (distance < 0) {
                    clearInterval(timer);
                    document.getElementById('countdown').innerHTML = "EXPIRADO!";
                    return;
                }
                
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                
                document.getElementById('countdown').innerHTML = 
                    hours + "h " + minutes + "m " + seconds + "s ";
            }, 1000);
        }
        
        startCountdown();
        
        // Smooth scroll para elementos
        document.addEventListener('DOMContentLoaded', function() {
            // Adicionar animações suaves
            const elements = document.querySelectorAll('.upsell-card');
            elements.forEach((element, index) => {
                element.style.opacity = '0';
                element.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    element.style.transition = 'all 0.6s ease';
                    element.style.opacity = '1';
                    element.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>
