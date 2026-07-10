-- SQL Simples para Sistema de Upsells
-- Execute este SQL no seu banco de dados

-- Tabela para configuração de upsells
CREATE TABLE IF NOT EXISTS `upsell_config` (
  `id` int(11) NOT NULL DEFAULT 1,
  `abandonment_rules` longtext NOT NULL COMMENT 'Regras de desconto para desistência em JSON',
  `post_purchase_rules` longtext NOT NULL COMMENT 'Regras de desconto para pós-compra em JSON',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Configuração de upsells';

-- Tabela para histórico de upsells
CREATE TABLE IF NOT EXISTS `upsell_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `original_quantity` int(11) DEFAULT 0 COMMENT 'Quantidade da compra original',
  `upsell_quantity` int(11) NOT NULL COMMENT 'Quantidade do upsell',
  `discount_percent` int(11) NOT NULL COMMENT 'Percentual de desconto aplicado',
  `original_price` decimal(10,2) NOT NULL COMMENT 'Preço original por unidade',
  `discounted_price` decimal(10,2) NOT NULL COMMENT 'Preço com desconto por unidade',
  `total_amount` decimal(10,2) NOT NULL COMMENT 'Valor total do upsell',
  `cpf` varchar(14) DEFAULT NULL COMMENT 'CPF informado no upsell',
  `upsell_type` enum('abandonment','post_purchase') DEFAULT 'post_purchase' COMMENT 'Tipo do upsell',
  `status` enum('pending','completed','cancelled') DEFAULT 'pending' COMMENT 'Status do upsell',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `product_id` (`product_id`),
  KEY `upsell_type` (`upsell_type`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Histórico de Upsells';

-- Inserir configurações padrão
INSERT INTO `upsell_config` (`id`, `abandonment_rules`, `post_purchase_rules`) VALUES
(1, 
 '[{"min_qty":50,"discount":20},{"min_qty":100,"discount":30},{"min_qty":200,"discount":40}]',
 '[{"min_qty":25,"discount":15},{"min_qty":50,"discount":25},{"min_qty":100,"discount":35}]'
) ON DUPLICATE KEY UPDATE 
abandonment_rules = VALUES(abandonment_rules),
post_purchase_rules = VALUES(post_purchase_rules);
