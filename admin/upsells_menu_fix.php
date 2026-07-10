<?php
// SOLUÇÃO RÁPIDA: Adicionar menu de Upsells

// 1. Abra o arquivo: admin/inc/header.php

// 2. Encontre esta linha (por volta da linha 280):
//    <li class="relative px-6 py-3">
//      <a class="inline-flex items-center w-full text-sm font-semibold transition-colors duration-150 hover:text-gray-800 dark:hover:text-gray-200"
//        href="./?page=system_info">

// 3. ADICIONE ANTES dessa linha o seguinte código:

echo '
            <li class="relative px-6 py-3">
              <a class="inline-flex items-center w-full text-sm font-semibold transition-colors duration-150 hover:text-gray-800 dark:hover:text-gray-200"
                href="./?page=upsells">
<i class="fa-duotone w-6 fa-chart-line text-lg"></i>
                <span class="ml-4">Upsells</span>
              </a>
            </li>
';

// 4. Salve o arquivo

// 5. Teste acessando: https://seusite.com/admin/?page=upsells

// ALTERNATIVA: Se não conseguir editar, use este código diretamente no admin/index.php
// Adicione este código antes da linha: $page = (isset($_GET['page']) ? $_GET['page'] : 'home');

if (isset($_GET['page']) && $_GET['page'] == 'upsells') {
    include 'upsells/index.php';
    exit();
}
?>
