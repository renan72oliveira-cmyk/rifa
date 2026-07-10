<?php
// Debug simples - sem dependências
echo "Teste básico funcionando!<br>";
echo "Data atual: " . date('Y-m-d H:i:s') . "<br>";
echo "PHP funcionando: " . phpversion() . "<br>";

// Testar se consegue incluir o header
echo "<br>Tentando incluir header...<br>";
try {
    require_once '../inc/header.php';
    echo "✅ Header incluído com sucesso!<br>";
} catch (Exception $e) {
    echo "❌ Erro ao incluir header: " . $e->getMessage() . "<br>";
}

echo "<br><a href='index.php'>← Voltar para Upsells</a>";
?>
