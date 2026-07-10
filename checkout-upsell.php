<?php
/**
 * Página de Checkout para Upsell
 * Processa a compra adicional com desconto
 */

require_once 'settings.php';

// Verifica se os parâmetros foram passados
if (!isset($_GET['quantity']) || !isset($_GET['discount'])) {
    header('Location: /');
    exit;
}

$additionalQuantity = intval($_GET['quantity']);
$discountPercent = intval($_GET['discount']);
$cpf = isset($_GET['cpf']) ? $_GET['cpf'] : '';

// Aqui você pode implementar a lógica completa:
// 1. Validar CPF
// 2. Calcular preços com desconto
// 3. Criar novo pedido
// 4. Redirecionar para pagamento

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Upsell - <?= $_settings->info('site_name') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h4 class="mb-0">🎯 Checkout Upsell</h4>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <h5>Oferta Especial Aplicada!</h5>
                            <p><strong>Quantidade adicional:</strong> <?= $additionalQuantity ?> cotas</p>
                            <p><strong>Desconto:</strong> <?= $discountPercent ?>% OFF</p>
                            <?php if ($cpf): ?>
                                <p><strong>CPF:</strong> <?= $cpf ?></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="alert alert-warning">
                            <h6>⚠️ Implementação Pendente</h6>
                            <p>Esta página precisa ser integrada com:</p>
                            <ul>
                                <li>Sistema de validação de CPF</li>
                                <li>Cálculo de preços com desconto</li>
                                <li>Criação de novo pedido</li>
                                <li>Integração com gateway de pagamento</li>
                            </ul>
                        </div>
                        
                        <div class="text-center">
                            <button class="btn btn-primary" onclick="history.back()">
                                ← Voltar
                            </button>
                            <button class="btn btn-success" onclick="alert('Implementar checkout completo')">
                                Finalizar Compra
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
