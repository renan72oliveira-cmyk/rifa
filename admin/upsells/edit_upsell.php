<?php
require_once '../inc/sess_auth.php';
require_once '../../config.php';

$db = new DBConnection();
$conn = $db->conn;

$id = intval($_GET['id']);
if (!$id) {
    header('Location: index.php');
    exit();
}

// Buscar upsell
$sql = "SELECT * FROM upsells WHERE id = $id";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    header('Location: index.php');
    exit();
}
$upsell = $result->fetch_assoc();

// Processar formulário
if ($_POST) {
    $name = $conn->real_escape_string($_POST['name']);
    $type = $conn->real_escape_string($_POST['type']);
    $status = isset($_POST['status']) ? 1 : 0;
    $title = $conn->real_escape_string($_POST['title']);
    $description = $conn->real_escape_string($_POST['description']);
    $button_text = $conn->real_escape_string($_POST['button_text']);
    $discount_rules = json_encode($_POST['discount_rules']);
    $products = json_encode($_POST['products']);
    $delay_minutes = intval($_POST['delay_minutes']);
    $expiry_hours = intval($_POST['expiry_hours']);
    
    $sql = "UPDATE upsells SET 
            name = '$name', 
            type = '$type', 
            status = $status, 
            title = '$title', 
            description = '$description', 
            button_text = '$button_text', 
            discount_rules = '$discount_rules', 
            products = '$products', 
            delay_minutes = $delay_minutes, 
            expiry_hours = $expiry_hours,
            updated_at = NOW()
            WHERE id = $id";
    
    if ($conn->query($sql)) {
        $_SESSION['success'] = 'Upsell atualizado com sucesso!';
        header('Location: index.php');
        exit();
    } else {
        $_SESSION['error'] = 'Erro ao atualizar upsell: ' . $conn->error;
    }
}

// Buscar produtos ativos
$products_query = $conn->query("SELECT id, name FROM product_list WHERE status = 1 ORDER BY name");
$all_products = [];
while ($row = $products_query->fetch_assoc()) {
    $all_products[] = $row;
}

// Decodificar dados do upsell
$selected_products = json_decode($upsell['products'], true) ?: [];
$discount_rules = json_decode($upsell['discount_rules'], true) ?: [];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Upsell - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../inc/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../inc/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Editar Upsell</h1>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Voltar
                    </a>
                </div>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Nome do Upsell *</label>
                        <input type="text" class="form-control" id="name" name="name" value="<?php echo htmlspecialchars($upsell['name']); ?>" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="type" class="form-label">Tipo *</label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="">Selecione o tipo</option>
                            <option value="abandonment" <?php echo $upsell['type'] == 'abandonment' ? 'selected' : ''; ?>>Upsell de Desistência</option>
                            <option value="post_purchase" <?php echo $upsell['type'] == 'post_purchase' ? 'selected' : ''; ?>>Upsell Pós-Compra</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="title" class="form-label">Título *</label>
                        <input type="text" class="form-control" id="title" name="title" value="<?php echo htmlspecialchars($upsell['title']); ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label for="button_text" class="form-label">Texto do Botão *</label>
                        <input type="text" class="form-control" id="button_text" name="button_text" value="<?php echo htmlspecialchars($upsell['button_text']); ?>" required>
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">Descrição *</label>
                        <textarea class="form-control" id="description" name="description" rows="3" required><?php echo htmlspecialchars($upsell['description']); ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <label for="delay_minutes" class="form-label">Delay (minutos)</label>
                        <input type="number" class="form-control" id="delay_minutes" name="delay_minutes" value="<?php echo $upsell['delay_minutes']; ?>" min="1">
                        <div class="form-text">Tempo para exibir o upsell após a ação</div>
                    </div>

                    <div class="col-md-6">
                        <label for="expiry_hours" class="form-label">Expiração (horas)</label>
                        <input type="number" class="form-control" id="expiry_hours" name="expiry_hours" value="<?php echo $upsell['expiry_hours']; ?>" min="1">
                        <div class="form-text">Tempo de validade da oferta</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Produtos Disponíveis</label>
                        <div class="row">
                            <?php foreach ($all_products as $product): ?>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="products[]" value="<?php echo $product['id']; ?>" id="product_<?php echo $product['id']; ?>" <?php echo in_array($product['id'], $selected_products) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="product_<?php echo $product['id']; ?>">
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Regras de Desconto Progressivo</label>
                        <div id="discount-rules">
                            <?php foreach ($discount_rules as $index => $rule): ?>
                                <div class="discount-rule row mb-2">
                                    <div class="col-md-4">
                                        <label class="form-label">Quantidade Mínima</label>
                                        <input type="number" class="form-control" name="discount_rules[<?php echo $index; ?>][min_qty]" value="<?php echo $rule['min_qty']; ?>" min="1">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Percentual de Desconto</label>
                                        <input type="number" class="form-control" name="discount_rules[<?php echo $index; ?>][discount]" value="<?php echo $rule['discount']; ?>" min="1" max="100">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Ações</label>
                                        <button type="button" class="btn btn-danger btn-sm remove-rule">
                                            <i class="fas fa-trash"></i> Remover
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if (empty($discount_rules)): ?>
                                <div class="discount-rule row mb-2">
                                    <div class="col-md-4">
                                        <label class="form-label">Quantidade Mínima</label>
                                        <input type="number" class="form-control" name="discount_rules[0][min_qty]" placeholder="Ex: 50" min="1">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Percentual de Desconto</label>
                                        <input type="number" class="form-control" name="discount_rules[0][discount]" placeholder="Ex: 20" min="1" max="100">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Ações</label>
                                        <button type="button" class="btn btn-danger btn-sm remove-rule">
                                            <i class="fas fa-trash"></i> Remover
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn btn-success btn-sm" id="add-rule">
                            <i class="fas fa-plus"></i> Adicionar Regra
                        </button>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="status" id="status" <?php echo $upsell['status'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="status">
                                Ativo
                            </label>
                        </div>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Salvar Alterações
                        </button>
                        <a href="index.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let ruleCount = <?php echo count($discount_rules); ?>;
        
        document.getElementById('add-rule').addEventListener('click', function() {
            const container = document.getElementById('discount-rules');
            const newRule = document.createElement('div');
            newRule.className = 'discount-rule row mb-2';
            newRule.innerHTML = `
                <div class="col-md-4">
                    <label class="form-label">Quantidade Mínima</label>
                    <input type="number" class="form-control" name="discount_rules[${ruleCount}][min_qty]" placeholder="Ex: 150" min="1">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Percentual de Desconto</label>
                    <input type="number" class="form-control" name="discount_rules[${ruleCount}][discount]" placeholder="Ex: 30" min="1" max="100">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Ações</label>
                    <button type="button" class="btn btn-danger btn-sm remove-rule">
                        <i class="fas fa-trash"></i> Remover
                    </button>
                </div>
            `;
            container.appendChild(newRule);
            ruleCount++;
        });

        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-rule')) {
                e.target.closest('.discount-rule').remove();
            }
        });
    </script>
</body>
</html>
