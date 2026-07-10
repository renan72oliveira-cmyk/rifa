<?php

if (!class_exists('DBConnection')) {
    require_once '../settings.php';
    require_once 'Connection.php';
}

class Upsell extends DBConnection
{
    public function __construct()
    {
        parent::__construct();
    }

    public function __destruct()
    {
    }

    public function update_upsell_config()
    {
        try {
            if (empty($_SESSION['userdata']['firstname']) || $_SESSION['userdata']['type'] != 1) {
                $resp['status'] = 'failed';
                $resp['msg'] = 'Não autorizado.';
                return json_encode($resp);
            }

            // Debug temporário
            error_log('POST data: ' . print_r($_POST, true));

        // Processar regras de desistência
        $abandonment_rules = [];
        if (isset($_POST['abandonment_rules'])) {
            $i = 0;
            while (isset($_POST['abandonment_rules'][$i]['min_quantity'])) {
                $rule = $_POST['abandonment_rules'][$i];
                if ($rule['min_quantity'] > 0 && $rule['additional_quantity'] > 0 && $rule['discount_percent'] >= 0) {
                    $abandonment_rules[] = [
                        'min_quantity' => intval($rule['min_quantity']),
                        'additional_quantity' => intval($rule['additional_quantity']),
                        'discount_percent' => intval($rule['discount_percent'])
                    ];
                }
                $i++;
            }
        }
        
        // Processar regras pós-compra
        $post_purchase_rules = [];
        if (isset($_POST['post_purchase_rules'])) {
            $i = 0;
            while (isset($_POST['post_purchase_rules'][$i]['min_quantity'])) {
                $rule = $_POST['post_purchase_rules'][$i];
                if ($rule['min_quantity'] > 0 && $rule['additional_quantity'] > 0 && $rule['discount_percent'] >= 0) {
                    $post_purchase_rules[] = [
                        'min_quantity' => intval($rule['min_quantity']),
                        'additional_quantity' => intval($rule['additional_quantity']),
                        'discount_percent' => intval($rule['discount_percent'])
                    ];
                }
                $i++;
            }
        }
        
        // Configurações gerais
        $inactivity_timeout = intval($_POST['inactivity_timeout']) ?: 300;
        $min_value = floatval($_POST['min_value']) ?: 7.00;
        $whatsapp_modal_enabled = isset($_POST['whatsapp_modal_enabled']) ? 1 : 0;
        $abandonment_modal_enabled = isset($_POST['abandonment_modal_enabled']) ? 1 : 0;
        $post_purchase_modal_enabled = isset($_POST['post_purchase_modal_enabled']) ? 1 : 0;

        // Verificar se a tabela existe, se não existir, criar
        $sql = "CREATE TABLE IF NOT EXISTS upsell_config (
            id INT PRIMARY KEY AUTO_INCREMENT,
            abandonment_rules TEXT,
            post_purchase_rules TEXT,
            inactivity_timeout INT DEFAULT 300,
            min_value DECIMAL(10,2) DEFAULT 7.00,
            whatsapp_modal_enabled TINYINT(1) DEFAULT 1,
            abandonment_modal_enabled TINYINT(1) DEFAULT 1,
            post_purchase_modal_enabled TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        if (!$this->conn->query($sql)) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Erro ao criar tabela: ' . $this->conn->error;
            return json_encode($resp);
        }

        // Atualizar ou inserir configurações
        $sql = "INSERT INTO upsell_config (
            id, 
            abandonment_rules, 
            post_purchase_rules, 
            inactivity_timeout,
            min_value,
            whatsapp_modal_enabled,
            abandonment_modal_enabled,
            post_purchase_modal_enabled,
            updated_at
        ) VALUES (1, ?, ?, ?, ?, ?, ?, ?, NOW()) 
        ON DUPLICATE KEY UPDATE 
            abandonment_rules = VALUES(abandonment_rules),
            post_purchase_rules = VALUES(post_purchase_rules),
            inactivity_timeout = VALUES(inactivity_timeout),
            min_value = VALUES(min_value),
            whatsapp_modal_enabled = VALUES(whatsapp_modal_enabled),
            abandonment_modal_enabled = VALUES(abandonment_modal_enabled),
            post_purchase_modal_enabled = VALUES(post_purchase_modal_enabled),
            updated_at = NOW()";
        
        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Erro ao preparar SQL: ' . $this->conn->error;
            return json_encode($resp);
        }
        
        $stmt->bind_param('ssidddd', 
            json_encode($abandonment_rules), 
            json_encode($post_purchase_rules),
            $inactivity_timeout,
            $min_value,
            $whatsapp_modal_enabled,
            $abandonment_modal_enabled,
            $post_purchase_modal_enabled
        );
        
        if (!$stmt->execute()) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Erro ao executar SQL: ' . $stmt->error;
            return json_encode($resp);
        }

        $resp['status'] = 'success';
        $resp['msg'] = 'Configurações salvas com sucesso!';
        
        // Log da ação
        $user_name = $_SESSION['userdata']['firstname'];
        $insert = $this->conn->query('INSERT INTO `logs` (`origin`, `description`) VALUES (\'UPSELL\', \'Configurações de upsell atualizadas pelo usuário ' . $user_name . '\')');
        
            return json_encode($resp);
            
        } catch (Exception $e) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Erro: ' . $e->getMessage();
            $resp['file'] = $e->getFile();
            $resp['line'] = $e->getLine();
            $resp['trace'] = $e->getTraceAsString();
            return json_encode($resp);
        } catch (Error $e) {
            $resp['status'] = 'failed';
            $resp['msg'] = 'Erro Fatal: ' . $e->getMessage();
            $resp['file'] = $e->getFile();
            $resp['line'] = $e->getLine();
            $resp['trace'] = $e->getTraceAsString();
            return json_encode($resp);
        }
    }
}

$action = (!isset($_GET['action']) ? 'none' : strtolower($_GET['action']));
$upsell = new Upsell();

switch ($action) {
    case 'update_config':
        echo $upsell->update_upsell_config();
        break;
    default:
        break;
}
?>