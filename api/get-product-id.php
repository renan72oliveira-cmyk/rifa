<?php
/**
 * API para obter ID do produto pelo slug
 */

require_once '../settings.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if (!isset($_GET['slug']) || empty($_GET['slug'])) {
        throw new Exception("Slug do produto não fornecido");
    }

    $slug = $_GET['slug'];

    // Busca o produto pelo slug
    $stmt = $conn->prepare("SELECT id FROM product_list WHERE slug = ? AND status = '1'");
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Produto não encontrado");
    }

    $product = $result->fetch_assoc();

    $response = [
        'success' => true,
        'product_id' => $product['id'],
        'message' => 'Produto encontrado'
    ];

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
