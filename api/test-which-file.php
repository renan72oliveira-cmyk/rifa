<?php
/**
 * Teste para verificar qual arquivo está sendo chamado
 */

header('Content-Type: application/json');

$response = [
    'success' => true,
    'message' => 'Arquivo test-which-file.php foi chamado',
    'debug' => [
        'request_uri' => $_SERVER['REQUEST_URI'] ?? 'N/A',
        'script_name' => $_SERVER['SCRIPT_NAME'] ?? 'N/A',
        'php_self' => $_SERVER['PHP_SELF'] ?? 'N/A',
        'http_host' => $_SERVER['HTTP_HOST'] ?? 'N/A',
        'server_name' => $_SERVER['SERVER_NAME'] ?? 'N/A',
        'timestamp' => date('Y-m-d H:i:s')
    ]
];

echo json_encode($response);
?>
