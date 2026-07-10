<?php
require_once '../config.php';
require_once '../classes/UpsellManager.php';

// Verificar se é uma execução via cron ou acesso direto autorizado
$cron_key = $_GET['key'] ?? '';
$expected_key = 'upsell_cron_2024'; // Altere esta chave por segurança

if ($cron_key !== $expected_key && !isset($_GET['admin'])) {
    http_response_code(403);
    die('Acesso negado');
}

$db = new DBConnection();
$conn = $db->conn;
$upsellManager = new UpsellManager($conn);

echo "=== PROCESSAMENTO DE UPSELLS ===\n";
echo "Iniciado em: " . date('Y-m-d H:i:s') . "\n\n";

// 1. Processar upsells de desistência
echo "1. Processando upsells de desistência...\n";
$abandonment_upsells = $upsellManager->getActiveUpsells('abandonment');
$abandonment_count = 0;

foreach ($abandonment_upsells as $upsell) {
    $carts = $upsellManager->getEligibleAbandonedCarts($upsell['delay_minutes']);
    
    foreach ($carts as $cart) {
        if (!$upsellManager->hasActiveUpsell($cart['customer_id'], $cart['product_id'], 'abandonment', $upsell['expiry_hours'])) {
            $discount_percentage = $upsellManager->calculateDiscount($cart['quantity'], $upsell['discount_rules']);
            
            if ($discount_percentage > 0) {
                $original_price = $cart['total_amount'];
                $discount_amount = ($original_price * $discount_percentage) / 100;
                $final_price = $original_price - $discount_amount;
                
                $upsellManager->markUpsellShown(
                    $upsell['id'],
                    $cart['customer_id'],
                    $cart['product_id'],
                    null,
                    'abandonment',
                    $cart['quantity'],
                    $discount_percentage,
                    $original_price,
                    $final_price
                );
                
                // Enviar email
                sendAbandonmentUpsellEmail($cart, $upsell, $discount_percentage, $final_price);
                $abandonment_count++;
                
                echo "  - Upsell enviado para cliente {$cart['customer_id']} (Produto {$cart['product_id']})\n";
            }
        }
    }
}

echo "Upsells de desistência processados: {$abandonment_count}\n\n";

// 2. Processar upsells pós-compra
echo "2. Processando upsells pós-compra...\n";
$post_purchase_upsells = $upsellManager->getActiveUpsells('post_purchase');
$post_purchase_count = 0;

foreach ($post_purchase_upsells as $upsell) {
    $sql = "SELECT o.*, c.firstname, c.lastname, c.email, c.phone, p.name as product_name, p.price
            FROM order_list o
            INNER JOIN customer_list c ON o.customer_id = c.id
            INNER JOIN product_list p ON o.product_id = p.id
            WHERE o.status = 2 
            AND o.date_updated >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
            AND o.date_updated <= DATE_SUB(NOW(), INTERVAL 2 MINUTE)
            ORDER BY o.date_updated DESC";

    $result = $conn->query($sql);
    
    while ($order = $result->fetch_assoc()) {
        if (!$upsellManager->hasActiveUpsell($order['customer_id'], $order['product_id'], 'post_purchase', $upsell['expiry_hours'])) {
            $discount_percentage = $upsellManager->calculateDiscount($order['quantity'], $upsell['discount_rules']);
            
            if ($discount_percentage > 0) {
                $suggested_quantity = calculateSuggestedQuantity($order['quantity']);
                $original_price = $order['product_price'] * $suggested_quantity;
                $discount_amount = ($original_price * $discount_percentage) / 100;
                $final_price = $original_price - $discount_amount;
                
                $upsellManager->markUpsellShown(
                    $upsell['id'],
                    $order['customer_id'],
                    $order['product_id'],
                    $order['id'],
                    'post_purchase',
                    $suggested_quantity,
                    $discount_percentage,
                    $original_price,
                    $final_price
                );
                
                // Enviar email
                sendPostPurchaseUpsellEmail($order, $upsell, $discount_percentage, $suggested_quantity, $final_price);
                $post_purchase_count++;
                
                echo "  - Upsell enviado para cliente {$order['customer_id']} (Pedido {$order['id']})\n";
            }
        }
    }
}

echo "Upsells pós-compra processados: {$post_purchase_count}\n\n";

// 3. Limpeza de dados antigos
echo "3. Executando limpeza de dados antigos...\n";
$cleanup_count = $upsellManager->cleanupOldAbandonedCarts(30);
echo "Carrinhos abandonados antigos removidos: {$cleanup_count}\n\n";

// 4. Estatísticas
echo "4. Estatísticas gerais:\n";
$stats = $upsellManager->getUpsellStats();

foreach ($stats as $stat) {
    echo "  - {$stat['upsell_name']} ({$stat['type']}):\n";
    echo "    * Exibidos: {$stat['total_shown']}\n";
    echo "    * Cliques: {$stat['total_clicked']} ({$stat['click_rate']}%)\n";
    echo "    * Conversões: {$stat['total_converted']} ({$stat['conversion_rate']}%)\n";
    echo "    * Receita: R$ " . number_format($stat['total_revenue'], 2, ',', '.') . "\n";
}

echo "\n=== PROCESSAMENTO CONCLUÍDO ===\n";
echo "Finalizado em: " . date('Y-m-d H:i:s') . "\n";

/**
 * Funções auxiliares
 */
function calculateSuggestedQuantity($current_quantity)
{
    if ($current_quantity <= 10) {
        return 25;
    } elseif ($current_quantity <= 50) {
        return 50;
    } elseif ($current_quantity <= 100) {
        return 100;
    } else {
        return $current_quantity;
    }
}

function sendAbandonmentUpsellEmail($cart, $upsell, $discount_percentage, $final_price)
{
    global $_settings;
    
    $customer_name = $cart['firstname'] . ' ' . $cart['lastname'];
    $customer_email = $cart['email'];
    $product_name = $cart['product_name'];
    $quantity = $cart['quantity'];
    $original_price = $cart['total_amount'];
    
    $subject = $upsell['title'];
    
    $message = "
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #f8f9fa; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #fff; padding: 30px; border: 1px solid #ddd; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; border-radius: 0 0 8px 8px; font-size: 12px; color: #666; }
            .cta-button { 
                display: inline-block; 
                background: #007bff; 
                color: white; 
                padding: 15px 30px; 
                text-decoration: none; 
                border-radius: 5px; 
                font-weight: bold; 
                margin: 20px 0; 
            }
            .discount-box { 
                background: #d4edda; 
                border: 1px solid #c3e6cb; 
                padding: 15px; 
                border-radius: 5px; 
                margin: 20px 0; 
            }
            .price-comparison { 
                display: flex; 
                justify-content: space-between; 
                margin: 15px 0; 
            }
            .original-price { text-decoration: line-through; color: #666; }
            .final-price { font-weight: bold; color: #28a745; font-size: 18px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>{$upsell['title']}</h2>
            </div>
            
            <div class='content'>
                <p>Olá <strong>{$customer_name}</strong>,</p>
                
                <p>{$upsell['description']}</p>
                
                <div class='discount-box'>
                    <h3>🎉 Oferta Especial para Você!</h3>
                    <p><strong>{$product_name}</strong></p>
                    <p>Quantidade: <strong>{$quantity} cotas</strong></p>
                    
                    <div class='price-comparison'>
                        <span class='original-price'>De: R$ " . number_format($original_price, 2, ',', '.') . "</span>
                        <span class='final-price'>Por: R$ " . number_format($final_price, 2, ',', '.') . "</span>
                    </div>
                    
                    <p><strong>Você economiza {$discount_percentage}%!</strong></p>
                </div>
                
                <p>Esta oferta é válida por <strong>{$upsell['expiry_hours']} horas</strong> e não se repetirá.</p>
                
                <div style='text-align: center;'>
                    <a href='" . BASE_URL . "upsell_redirect.php?type=abandonment&customer_id={$cart['customer_id']}&product_id={$cart['product_id']}&upsell_id={$upsell['id']}' class='cta-button'>
                        {$upsell['button_text']}
                    </a>
                </div>
                
                <p><small>Esta oferta é exclusiva e personalizada para você. Não perca esta oportunidade!</small></p>
            </div>
            
            <div class='footer'>
                <p>{$_settings->info('name')}</p>
                <p>Se você não deseja receber mais ofertas como esta, <a href='" . BASE_URL . "unsubscribe.php?email={$customer_email}'>clique aqui</a>.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Enviar email
    if ($_settings->info('smtp_host')) {
        require_once '../libs/phpmailer/src/Exception.php';
        require_once '../libs/phpmailer/src/PHPMailer.php';
        require_once '../libs/phpmailer/src/SMTP.php';
        
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        try {
            $mail->isSMTP();
            $mail->SMTPAuth = true;
            $mail->Host = $_settings->info('smtp_host');
            $mail->Username = $_settings->info('smtp_user');
            $mail->Password = $_settings->info('smtp_pass');
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = $_settings->info('smtp_port');
            $mail->CharSet = 'UTF-8';
            
            $mail->setFrom($_settings->info('smtp_user'), $_settings->info('name'));
            $mail->addAddress($customer_email, $customer_name);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $message;
            
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Erro ao enviar email de upsell: " . $e->getMessage());
            return false;
        }
    } else {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        return mail($customer_email, $subject, $message, $headers);
    }
}

function sendPostPurchaseUpsellEmail($order, $upsell, $discount_percentage, $suggested_quantity, $final_price)
{
    global $_settings;
    
    $customer_name = $order['firstname'] . ' ' . $order['lastname'];
    $customer_email = $order['email'];
    $product_name = $order['product_name'];
    $order_quantity = $order['quantity'];
    $order_total = $order['total_amount'];
    
    $subject = $upsell['title'];
    
    $message = "
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #f8f9fa; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #fff; padding: 30px; border: 1px solid #ddd; }
            .footer { background: #f8f9fa; padding: 20px; text-align: center; border-radius: 0 0 8px 8px; font-size: 12px; color: #666; }
            .cta-button { 
                display: inline-block; 
                background: #28a745; 
                color: white; 
                padding: 15px 30px; 
                text-decoration: none; 
                border-radius: 5px; 
                font-weight: bold; 
                margin: 20px 0; 
            }
            .congratulations-box { 
                background: #d1ecf1; 
                border: 1px solid #bee5eb; 
                padding: 15px; 
                border-radius: 5px; 
                margin: 20px 0; 
            }
            .upsell-box { 
                background: #d4edda; 
                border: 1px solid #c3e6cb; 
                padding: 15px; 
                border-radius: 5px; 
                margin: 20px 0; 
            }
            .price-comparison { 
                display: flex; 
                justify-content: space-between; 
                margin: 15px 0; 
            }
            .original-price { text-decoration: line-through; color: #666; }
            .final-price { font-weight: bold; color: #28a745; font-size: 18px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>🎉 Parabéns pela sua compra!</h2>
            </div>
            
            <div class='content'>
                <p>Olá <strong>{$customer_name}</strong>,</p>
                
                <div class='congratulations-box'>
                    <h3>✅ Compra Confirmada!</h3>
                    <p><strong>{$product_name}</strong></p>
                    <p>Quantidade: <strong>{$order_quantity} cotas</strong></p>
                    <p>Valor pago: <strong>R$ " . number_format($order_total, 2, ',', '.') . "</strong></p>
                </div>
                
                <p>{$upsell['description']}</p>
                
                <div class='upsell-box'>
                    <h3>🚀 Oferta Especial para Você!</h3>
                    <p><strong>{$product_name}</strong></p>
                    <p>Quantidade sugerida: <strong>{$suggested_quantity} cotas adicionais</strong></p>
                    
                    <div class='price-comparison'>
                        <span class='original-price'>De: R$ " . number_format($final_price / (1 - $discount_percentage/100), 2, ',', '.') . "</span>
                        <span class='final-price'>Por: R$ " . number_format($final_price, 2, ',', '.') . "</span>
                    </div>
                    
                    <p><strong>Você economiza {$discount_percentage}%!</strong></p>
                </div>
                
                <p>Esta oferta é válida por <strong>{$upsell['expiry_hours']} horas</strong> e é exclusiva para você.</p>
                
                <div style='text-align: center;'>
                    <a href='" . BASE_URL . "upsell_redirect.php?type=post_purchase&customer_id={$order['customer_id']}&product_id={$order['product_id']}&upsell_id={$upsell['id']}' class='cta-button'>
                        {$upsell['button_text']}
                    </a>
                </div>
                
                <p><small>Esta oferta é exclusiva e personalizada para você. Não perca esta oportunidade!</small></p>
            </div>
            
            <div class='footer'>
                <p>{$_settings->info('name')}</p>
                <p>Se você não deseja receber mais ofertas como esta, <a href='" . BASE_URL . "unsubscribe.php?email={$customer_email}'>clique aqui</a>.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    // Enviar email
    if ($_settings->info('smtp_host')) {
        require_once '../libs/phpmailer/src/Exception.php';
        require_once '../libs/phpmailer/src/PHPMailer.php';
        require_once '../libs/phpmailer/src/SMTP.php';
        
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        try {
            $mail->isSMTP();
            $mail->SMTPAuth = true;
            $mail->Host = $_settings->info('smtp_host');
            $mail->Username = $_settings->info('smtp_user');
            $mail->Password = $_settings->info('smtp_pass');
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = $_settings->info('smtp_port');
            $mail->CharSet = 'UTF-8';
            
            $mail->setFrom($_settings->info('smtp_user'), $_settings->info('name'));
            $mail->addAddress($customer_email, $customer_name);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $message;
            
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Erro ao enviar email de upsell pós-compra: " . $e->getMessage());
            return false;
        }
    } else {
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
        return mail($customer_email, $subject, $message, $headers);
    }
}
?>
