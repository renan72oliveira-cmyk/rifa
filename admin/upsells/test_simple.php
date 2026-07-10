<?php
// Teste simples para verificar se a página está funcionando
echo "Teste da página de upsells funcionando!";
echo "<br>";
echo "Data/Hora: " . date('Y-m-d H:i:s');
echo "<br>";
echo "URL atual: " . $_SERVER['REQUEST_URI'];
echo "<br>";
echo "Página: " . ($_GET['page'] ?? 'não definida');
?>
