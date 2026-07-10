<?php
/**
 * API para processar upsell
 * Adiciona produto ao carrinho com desconto e redireciona para checkout
 */

require_once '../settings.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    // Verifica se o usuário está logado
    if (!$_settings->userdata('id')) {
        throw new Exception("Usuário não está logado");
    }

    // Valida parâmetros
    if (!isset($_POST['product_id']) || !isset($_POST['quantity']) || !isset($_POST['discount'])) {
        throw new Exception("Parâmetros obrigatórios não fornecidos");
    }

    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $discount = intval($_POST['discount']);
    $cpf = isset($_POST['cpf']) ? $_POST['cpf'] : '';
    $upsell_type = isset($_POST['upsell_type']) ? $_POST['upsell_type'] : 'post_purchase';
    $original_quantity = isset($_POST['original_quantity']) ? intval($_POST['original_quantity']) : 0;

    // Valida CPF se fornecido (agora é opcional)
    if ($cpf && !validateCPF($cpf)) {
        throw new Exception("CPF inválido");
    }

    // Busca informações do produto
    $stmt = $conn->prepare("SELECT id, name, price, qty_numbers, status FROM product_list WHERE id = ?");
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Produto não encontrado");
    }

    $product = $result->fetch_assoc();

    // Verifica se o produto está ativo
    if ($product['status'] != '1') {
        throw new Exception("Produto não está disponível para compra");
    }

    // Verifica se há cotas suficientes
    if ($quantity > $product['qty_numbers']) {
        throw new Exception("Quantidade solicitada excede o limite disponível");
    }

    // Calcula preço com desconto
    $original_price = $product['price'];
    $discounted_price = $original_price * (1 - $discount / 100);
    $total_amount = $discounted_price * $quantity;

    // Limpa carrinho anterior
    $customer_id = $_settings->userdata('id');
    $conn->query("DELETE FROM cart_list WHERE customer_id = '$customer_id'");

    // Adiciona produto ao carrinho com preço com desconto
    $stmt = $conn->prepare("INSERT INTO cart_list (customer_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
    $stmt->bind_param('iiid', $customer_id, $product_id, $quantity, $discounted_price);
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao adicionar produto ao carrinho: " . $conn->error);
    }

    // Registra o upsell para estatísticas
    $stmt = $conn->prepare("INSERT INTO upsell_history (customer_id, product_id, original_quantity, upsell_quantity, discount_percent, original_price, discounted_price, total_amount, cpf, upsell_type, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param('iiiiidddss', $customer_id, $product_id, $original_quantity, $quantity, $discount, $original_price, $discounted_price, $total_amount, $cpf, $upsell_type);
    
    if (!$stmt->execute()) {
        error_log('Upsell Process API: Erro ao registrar histórico: ' . $conn->error);
        // Não falha o processo se o log der erro, apenas registra
    } else {
        error_log('Upsell Process API: Histórico registrado com sucesso - Customer: ' . $customer_id . ', Product: ' . $product_id . ', Discount: ' . $discount . '%');
    }

    $response = [
        'success' => true,
        'message' => 'Produto adicionado ao carrinho com sucesso',
        'data' => [
            'product_id' => $product_id,
            'quantity' => $quantity,
            'discount' => $discount,
            'original_price' => $original_price,
            'discounted_price' => $discounted_price,
            'total_amount' => $total_amount,
            'product_name' => $product['name']
        ]
    ];

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);

/**
 * Valida CPF
 */
function validateCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    if (strlen($cpf) != 11) {
        return false;
    }
    
    if (preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    
    return true;
}
?>
