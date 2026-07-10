<?php
/**
 * Página de Checkout Integrada
 * Redireciona para o sistema de checkout existente
 */

require_once 'settings.php';

// Verifica se o usuário está logado
if (!$_settings->userdata('id')) {
    header('Location: /login');
    exit;
}

// Verifica se há itens no carrinho
$customer_id = $_settings->userdata('id');
$cart_query = $conn->query("SELECT c.*, p.name, p.price FROM cart_list c 
                           INNER JOIN product_list p ON c.product_id = p.id 
                           WHERE c.customer_id = '$customer_id'");

if ($cart_query->num_rows === 0) {
    header('Location: /');
    exit;
}

// Redireciona para a página de produto do primeiro item do carrinho
$cart_item = $cart_query->fetch_assoc();
$product_id = $cart_item['product_id'];

// Busca o slug do produto
$product_query = $conn->query("SELECT slug FROM product_list WHERE id = '$product_id'");
$product = $product_query->fetch_assoc();

if ($product) {
    header("Location: /campanha/{$product['slug']}");
} else {
    header('Location: /');
}
exit;
?>
