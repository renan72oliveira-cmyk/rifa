<?php
/**
 * API para buscar configurações de upsell
 */

require_once '../settings.php';
header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    $sql = "SELECT * FROM upsell_config WHERE id = 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows === 0) {
        // Configurações padrão se não existir
        $config = [
            'abandonment_rules' => [
                ['min_quantity' => 50, 'additional_quantity' => 100, 'discount_percent' => 20],
                ['min_quantity' => 100, 'additional_quantity' => 150, 'discount_percent' => 30],
                ['min_quantity' => 200, 'additional_quantity' => 200, 'discount_percent' => 40]
            ],
            'post_purchase_rules' => [
                ['min_quantity' => 25, 'additional_quantity' => 50, 'discount_percent' => 15],
                ['min_quantity' => 50, 'additional_quantity' => 100, 'discount_percent' => 25],
                ['min_quantity' => 100, 'additional_quantity' => 150, 'discount_percent' => 35]
            ],
            'inactivity_timeout' => 300000 // 5 minutos em milissegundos (padrão)
        ];
    } else {
        $data = $result->fetch_assoc();
        
        // Converte campos das regras para formato compatível
        $convertRules = function($rules) {
            if (!$rules) return [];
            return array_map(function($rule) {
                return [
                    'min_quantity' => $rule['min_qty'] ?? $rule['min_quantity'] ?? 0,
                    'additional_quantity' => $rule['additional_quantity'] ?? 100,
                    'discount_percent' => $rule['discount'] ?? $rule['discount_percent'] ?? 0
                ];
            }, $rules);
        };
        
        // Converte tempo de inatividade de segundos para milissegundos
        $inactivityTimeout = isset($data['inactivity_timeout']) ? 
            (intval($data['inactivity_timeout']) * 1000) : 300000; // Padrão: 5 minutos
        
        $config = [
            'abandonment_rules' => $convertRules(json_decode($data['abandonment_rules'], true)),
            'post_purchase_rules' => $convertRules(json_decode($data['post_purchase_rules'], true)),
            'inactivity_timeout' => $inactivityTimeout
        ];
    }
    
    $response = [
        'success' => true,
        'config' => $config
    ];
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
