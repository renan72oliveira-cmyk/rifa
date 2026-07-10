<?php
require_once 'config.php';

session_start();

// Verificar se há dados de upsell na sessão
if (!isset($_SESSION['upsell_data'])) {
    header('Location: ' . BASE_URL);
    exit();
}

$upsell_data = $_SESSION['upsell_data'];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compra Realizada com Sucesso!</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .success-container {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        .success-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 600px;
            margin: 0 auto;
        }
        .success-header {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            padding: 40px;
            text-align: center;
        }
        .success-body {
            padding: 40px;
        }
        .success-icon {
            font-size: 80px;
            color: #28a745;
            margin-bottom: 20px;
        }
        .celebration {
            animation: bounce 2s infinite;
        }
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }
        .order-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .next-steps {
            background: #e3f2fd;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        .cta-button {
            background: linear-gradient(45deg, #007bff, #0056b3);
            border: none;
            padding: 15px 30px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 50px;
            color: white;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .cta-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 123, 255, 0.3);
            color: white;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="container">
            <div class="success-card">
                <div class="success-header">
                    <i class="fas fa-check-circle success-icon celebration"></i>
                    <h1>Compra Realizada com Sucesso!</h1>
                    <p class="mb-0">Obrigado por aproveitar nossa oferta especial!</p>
                </div>
                
                <div class="success-body text-center">
                    <h3>🎉 Parabéns!</h3>
                    <p>Sua compra foi processada com sucesso e você aproveitou nosso desconto especial de <strong><?php echo $upsell_data['discount_percentage']; ?>%</strong>!</p>
                    
                    <div class="order-details">
                        <h5>Detalhes da Compra</h5>
                        <p><strong>Quantidade:</strong> <?php echo $upsell_data['quantity']; ?> cotas</p>
                        <p><strong>Valor original:</strong> R$ <?php echo number_format($upsell_data['original_price'], 2, ',', '.'); ?></p>
                        <p><strong>Desconto aplicado:</strong> <?php echo $upsell_data['discount_percentage']; ?>%</p>
                        <p><strong>Valor final:</strong> R$ <?php echo number_format($upsell_data['final_price'], 2, ',', '.'); ?></p>
                        <p class="text-success"><strong>Você economizou:</strong> R$ <?php echo number_format($upsell_data['original_price'] - $upsell_data['final_price'], 2, ',', '.'); ?>!</p>
                    </div>
                    
                    <div class="next-steps">
                        <h5>Próximos Passos</h5>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-envelope text-primary"></i> Você receberá um email de confirmação</li>
                            <li><i class="fas fa-ticket-alt text-primary"></i> Suas cotas já estão reservadas</li>
                            <li><i class="fas fa-calendar text-primary"></i> Acompanhe o sorteio em nossa página</li>
                        </ul>
                    </div>
                    
                    <div class="mt-4">
                        <a href="<?php echo BASE_URL; ?>meus-numeros" class="btn cta-button me-3">
                            <i class="fas fa-ticket-alt"></i> Ver Minhas Cotas
                        </a>
                        <a href="<?php echo BASE_URL; ?>campanhas" class="btn btn-outline-primary">
                            <i class="fas fa-list"></i> Ver Outras Campanhas
                        </a>
                    </div>
                    
                    <div class="mt-4">
                        <small class="text-muted">
                            Obrigado por confiar em nós! Boa sorte no sorteio! 🍀
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Limpar dados da sessão após exibir a página
        setTimeout(function() {
            // Aqui você pode limpar os dados da sessão se necessário
        }, 5000);
        
        // Adicionar confetes ou efeitos visuais
        document.addEventListener('DOMContentLoaded', function() {
            // Efeito de confetes (opcional)
            createConfetti();
        });
        
        function createConfetti() {
            const colors = ['#28a745', '#20c997', '#007bff', '#ffc107', '#dc3545'];
            const confettiCount = 50;
            
            for (let i = 0; i < confettiCount; i++) {
                setTimeout(() => {
                    const confetti = document.createElement('div');
                    confetti.style.position = 'fixed';
                    confetti.style.width = '10px';
                    confetti.style.height = '10px';
                    confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                    confetti.style.left = Math.random() * 100 + 'vw';
                    confetti.style.top = '-10px';
                    confetti.style.zIndex = '9999';
                    confetti.style.borderRadius = '50%';
                    confetti.style.animation = 'fall 3s linear forwards';
                    
                    document.body.appendChild(confetti);
                    
                    setTimeout(() => {
                        confetti.remove();
                    }, 3000);
                }, i * 50);
            }
        }
        
        // Adicionar CSS para animação de queda
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fall {
                to {
                    transform: translateY(100vh) rotate(360deg);
                }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
