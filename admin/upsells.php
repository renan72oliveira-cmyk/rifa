<?php
// Redirecionamento para o sistema de upsells seguindo a lógica do admin
require_once 'inc/sess_auth.php';

// Redirecionar para a página principal de upsells
header('Location: upsells/index.php');
exit();
?>
