<?php
require_once 'config.php';
require_once 'classes/UpsellManager.php';

$db = new DBConnection();
$conn = $db->conn;
$upsellManager = new UpsellManager($conn);

$type = $_GET['type'] ?? '';
$customer_id = intval($_GET['customer_id'] ?? 0);
$product_id = intval($_GET['product_id'] ?? 0);
$upsell_id = intval($_GET['upsell_id'] ?? 0);

if (!$type || !$customer_id || !$product_id || !$upsell_id) {
    header('Location: ' . BASE_URL);
    exit();
}

// Marcar upsell como clicado
$upsellManager->markUpsellClicked($upsell_id, $customer_id, $product_id);

// Buscar dados do upsell
$sql = "SELECT * FROM upsells WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $upsell_id);
$stmt->execute();
$upsell = $stmt->get_result()->fetch_assoc();

if (!$upsell) {
    header('Location: ' . BASE_URL);
    exit();
}

// Buscar dados do produto
$sql = "SELECT * FROM product_list WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    header('Location: ' . BASE_URL);
    exit();
}

// Buscar dados do cliente
$sql = "SELECT * FROM customer_list WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();

if (!$customer) {
    header('Location: ' . BASE_URL);
    exit();
}

// Buscar dados do carrinho abandonado (se for upsell de desistência)
$abandoned_cart = null;
if ($type == 'abandonment') {
    $sql = "SELECT * FROM abandoned_carts WHERE customer_id = ? AND product_id = ? AND recovered_at IS NULL ORDER BY abandoned_at DESC LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ii', $customer_id, $product_id);
    $stmt->execute();
    $abandoned_cart = $stmt->get_result()->fetch_assoc();
}

// Calcular desconto
$discount_rules = json_decode($upsell['discount_rules'], true);
$quantity = $abandoned_cart ? $abandoned_cart['quantity'] : 1;
$discount_percentage = $upsellManager->calculateDiscount($quantity, $discount_rules);

$original_price = $abandoned_cart ? $abandoned_cart['total_amount'] : ($product['price'] * $quantity);
$discount_amount = ($original_price * $discount_percentage) / 100;
$final_price = $original_price - $discount_amount;

// Armazenar dados na sessão para o checkout
session_start();
$_SESSION['upsell_data'] = [
    'upsell_id' => $upsell_id,
    'customer_id' => $customer_id,
    'product_id' => $product_id,
    'quantity' => $quantity,
    'discount_percentage' => $discount_percentage,
    'original_price' => $original_price,
    'final_price' => $final_price,
    'type' => $type
];

// Redirecionar para página de upsell
header('Location: ' . BASE_URL . 'upsell_page.php');
exit();
?>
