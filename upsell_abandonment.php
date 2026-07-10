<?php
require_once 'config.php';
require_once 'classes/UpsellManager.php';

$db = new DBConnection();
$conn = $db->conn;
$upsellManager = new UpsellManager($conn);

// Buscar upsells de desistência ativos
$upsells = $upsellManager->getActiveUpsells('abandonment');

if (empty($upsells)) {
    exit('Nenhum upsell de desistência ativo');
}

// Buscar carrinhos abandonados elegíveis
$abandoned_carts = [];
foreach ($upsells as $upsell) {
    $carts = $upsellManager->getEligibleAbandonedCarts($upsell['delay_minutes']);
    foreach ($carts as $cart) {
        // Verificar se cliente já tem upsell ativo
        if (!$upsellManager->hasActiveUpsell($cart['customer_id'], $cart['product_id'], 'abandonment', $upsell['expiry_hours'])) {
            $abandoned_carts[] = [
                'cart' => $cart,
                'upsell' => $upsell
            ];
        }
    }
}

// Processar cada carrinho abandonado
foreach ($abandoned_carts as $item) {
    $cart = $item['cart'];
    $upsell = $item['upsell'];
    
    // Calcular desconto
    $discount_percentage = $upsellManager->calculateDiscount($cart['quantity'], $upsell['discount_rules']);
    
    if ($discount_percentage > 0) {
        $original_price = $cart['total_amount'];
        $discount_amount = ($original_price * $discount_percentage) / 100;
        $final_price = $original_price - $discount_amount;
        
        // Registrar upsell como exibido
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
        
        // Enviar email com upsell
        sendAbandonmentUpsellEmail($cart, $upsell, $discount_percentage, $final_price);
        
        // Log da ação
        error_log("Upsell de desistência enviado para cliente {$cart['customer_id']} - Produto {$cart['product_id']} - Desconto {$discount_percentage}%");
    }
}

/**
 * Envia email com upsell de desistência
 */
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
        require_once 'libs/phpmailer/src/Exception.php';
        require_once 'libs/phpmailer/src/PHPMailer.php';
        require_once 'libs/phpmailer/src/SMTP.php';
        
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

echo "Processamento de upsells de desistência concluído. " . count($abandoned_carts) . " upsells enviados.";
?>
