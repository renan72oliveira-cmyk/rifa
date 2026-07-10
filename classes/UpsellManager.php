<?php

class UpsellManager
{
    private $conn;
    
    public function __construct($connection)
    {
        $this->conn = $connection;
    }
    
    /**
     * Busca upsells ativos por tipo
     */
    public function getActiveUpsells($type)
    {
        $sql = "SELECT * FROM upsells WHERE type = ? AND status = 1 ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('s', $type);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $upsells = [];
        while ($row = $result->fetch_assoc()) {
            $row['discount_rules'] = json_decode($row['discount_rules'], true);
            $row['products'] = json_decode($row['products'], true);
            $upsells[] = $row;
        }
        
        return $upsells;
    }
    
    /**
     * Calcula o desconto baseado na quantidade de cotas
     */
    public function calculateDiscount($quantity, $discount_rules)
    {
        if (empty($discount_rules)) {
            return 0;
        }
        
        // Ordenar regras por quantidade mínima (maior para menor)
        usort($discount_rules, function($a, $b) {
            return $b['min_qty'] - $a['min_qty'];
        });
        
        // Encontrar a regra aplicável
        foreach ($discount_rules as $rule) {
            if ($quantity >= $rule['min_qty']) {
                return $rule['discount'];
            }
        }
        
        return 0;
    }
    
    /**
     * Registra carrinho abandonado
     */
    public function registerAbandonedCart($customer_id, $product_id, $quantity, $total_amount, $session_data = null)
    {
        // Verificar se já existe um carrinho abandonado recente
        $sql = "SELECT id FROM abandoned_carts 
                WHERE customer_id = ? AND product_id = ? 
                AND abandoned_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)
                AND recovered_at IS NULL";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ii', $customer_id, $product_id);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            return false; // Já existe um carrinho abandonado recente
        }
        
        $sql = "INSERT INTO abandoned_carts (customer_id, product_id, quantity, total_amount, session_data) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iiids', $customer_id, $product_id, $quantity, $total_amount, $session_data);
        
        return $stmt->execute();
    }
    
    /**
     * Busca carrinhos abandonados elegíveis para upsell
     */
    public function getEligibleAbandonedCarts($delay_minutes = 5)
    {
        $sql = "SELECT ac.*, c.firstname, c.lastname, c.email, c.phone, p.name as product_name, p.price
                FROM abandoned_carts ac
                INNER JOIN customer_list c ON ac.customer_id = c.id
                INNER JOIN product_list p ON ac.product_id = p.id
                WHERE ac.abandoned_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)
                AND ac.recovered_at IS NULL
                AND ac.upsell_shown = 0
                AND p.status = 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $delay_minutes);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $carts = [];
        while ($row = $result->fetch_assoc()) {
            $carts[] = $row;
        }
        
        return $carts;
    }
    
    /**
     * Marca upsell como exibido
     */
    public function markUpsellShown($upsell_id, $customer_id, $product_id, $order_id = null, $upsell_type, $quantity, $discount_applied = null, $original_price = null, $final_price = null)
    {
        $sql = "INSERT INTO upsell_history (upsell_id, customer_id, product_id, order_id, upsell_type, quantity, discount_applied, original_price, final_price, status, shown_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'shown', NOW())";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iiiiisidd', $upsell_id, $customer_id, $product_id, $order_id, $upsell_type, $quantity, $discount_applied, $original_price, $final_price);
        
        if ($stmt->execute()) {
            // Marcar carrinho abandonado como tendo upsell exibido
            if ($upsell_type == 'abandonment') {
                $sql = "UPDATE abandoned_carts SET upsell_shown = 1, upsell_shown_at = NOW() 
                        WHERE customer_id = ? AND product_id = ? AND recovered_at IS NULL";
                $stmt = $this->conn->prepare($sql);
                $stmt->bind_param('ii', $customer_id, $product_id);
                $stmt->execute();
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Marca upsell como clicado
     */
    public function markUpsellClicked($upsell_id, $customer_id, $product_id)
    {
        $sql = "UPDATE upsell_history 
                SET status = 'clicked', clicked_at = NOW() 
                WHERE upsell_id = ? AND customer_id = ? AND product_id = ? 
                AND status = 'shown' 
                ORDER BY shown_at DESC LIMIT 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iii', $upsell_id, $customer_id, $product_id);
        
        return $stmt->execute();
    }
    
    /**
     * Marca upsell como convertido
     */
    public function markUpsellConverted($upsell_id, $customer_id, $product_id, $order_id)
    {
        $sql = "UPDATE upsell_history 
                SET status = 'converted', converted_at = NOW() 
                WHERE upsell_id = ? AND customer_id = ? AND product_id = ? 
                AND status IN ('shown', 'clicked') 
                ORDER BY shown_at DESC LIMIT 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iii', $upsell_id, $customer_id, $product_id);
        
        if ($stmt->execute()) {
            // Marcar carrinho como recuperado
            $sql = "UPDATE abandoned_carts 
                    SET recovered_at = NOW() 
                    WHERE customer_id = ? AND product_id = ? AND recovered_at IS NULL";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param('ii', $customer_id, $product_id);
            $stmt->execute();
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Busca estatísticas de upsells
     */
    public function getUpsellStats($upsell_id = null)
    {
        $where_clause = $upsell_id ? "WHERE uh.upsell_id = ?" : "";
        $params = $upsell_id ? [$upsell_id] : [];
        
        $sql = "SELECT 
                    uh.upsell_id,
                    u.name as upsell_name,
                    u.type,
                    COUNT(*) as total_shown,
                    SUM(CASE WHEN uh.status = 'clicked' THEN 1 ELSE 0 END) as total_clicked,
                    SUM(CASE WHEN uh.status = 'converted' THEN 1 ELSE 0 END) as total_converted,
                    ROUND(
                        (SUM(CASE WHEN uh.status = 'clicked' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2
                    ) as click_rate,
                    ROUND(
                        (SUM(CASE WHEN uh.status = 'converted' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2
                    ) as conversion_rate,
                    SUM(CASE WHEN uh.status = 'converted' THEN uh.final_price ELSE 0 END) as total_revenue
                FROM upsell_history uh
                INNER JOIN upsells u ON uh.upsell_id = u.id
                $where_clause
                GROUP BY uh.upsell_id, u.name, u.type";
        
        $stmt = $this->conn->prepare($sql);
        if ($upsell_id) {
            $stmt->bind_param('i', $upsell_id);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        
        $stats = [];
        while ($row = $result->fetch_assoc()) {
            $stats[] = $row;
        }
        
        return $stats;
    }
    
    /**
     * Limpa carrinhos abandonados antigos
     */
    public function cleanupOldAbandonedCarts($days = 30)
    {
        $sql = "DELETE FROM abandoned_carts 
                WHERE abandoned_at < DATE_SUB(NOW(), INTERVAL ? DAY) 
                AND recovered_at IS NULL";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('i', $days);
        
        return $stmt->execute();
    }
    
    /**
     * Verifica se cliente já tem upsell ativo
     */
    public function hasActiveUpsell($customer_id, $product_id, $upsell_type, $expiry_hours = 24)
    {
        $sql = "SELECT id FROM upsell_history 
                WHERE customer_id = ? AND product_id = ? AND upsell_type = ? 
                AND status = 'shown' 
                AND shown_at > DATE_SUB(NOW(), INTERVAL ? HOUR)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iisi', $customer_id, $product_id, $upsell_type, $expiry_hours);
        $stmt->execute();
        
        return $stmt->get_result()->num_rows > 0;
    }
}
