-- Tabela para configuração de upsells
CREATE TABLE IF NOT EXISTS `upsells` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Nome do upsell',
  `type` enum('abandonment','post_purchase') NOT NULL COMMENT 'Tipo do upsell',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Status ativo/inativo',
  `title` varchar(255) NOT NULL COMMENT 'Título do upsell',
  `description` text NOT NULL COMMENT 'Descrição do upsell',
  `button_text` varchar(100) NOT NULL DEFAULT 'Comprar Agora' COMMENT 'Texto do botão',
  `discount_rules` longtext NOT NULL COMMENT 'Regras de desconto em JSON',
  `products` longtext NOT NULL COMMENT 'IDs dos produtos em JSON',
  `delay_minutes` int(11) NOT NULL DEFAULT 5 COMMENT 'Delay em minutos para exibir',
  `expiry_hours` int(11) NOT NULL DEFAULT 24 COMMENT 'Expiração em horas',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_type` (`type`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Configuração de upsells';

-- Tabela para histórico de upsells exibidos
CREATE TABLE IF NOT EXISTS `upsell_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `upsell_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL COMMENT 'ID do pedido original',
  `upsell_type` enum('abandonment','post_purchase') NOT NULL,
  `discount_applied` decimal(5,2) DEFAULT NULL COMMENT 'Desconto aplicado em %',
  `original_price` decimal(10,2) DEFAULT NULL COMMENT 'Preço original',
  `final_price` decimal(10,2) DEFAULT NULL COMMENT 'Preço final',
  `quantity` int(11) NOT NULL COMMENT 'Quantidade de cotas',
  `status` enum('shown','clicked','converted','expired') NOT NULL DEFAULT 'shown',
  `shown_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `clicked_at` timestamp NULL DEFAULT NULL,
  `converted_at` timestamp NULL DEFAULT NULL,
  `expired_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_upsell_id` (`upsell_id`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_status` (`status`),
  KEY `idx_shown_at` (`shown_at`),
  FOREIGN KEY (`upsell_id`) REFERENCES `upsells` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`customer_id`) REFERENCES `customer_list` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `product_list` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Histórico de upsells exibidos';

-- Tabela para carrinho abandonado
CREATE TABLE IF NOT EXISTS `abandoned_carts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `session_data` longtext COMMENT 'Dados da sessão em JSON',
  `abandoned_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `recovered_at` timestamp NULL DEFAULT NULL,
  `upsell_shown` tinyint(1) NOT NULL DEFAULT 0,
  `upsell_shown_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `idx_product_id` (`product_id`),
  KEY `idx_abandoned_at` (`abandoned_at`),
  KEY `idx_recovered` (`recovered_at`),
  FOREIGN KEY (`customer_id`) REFERENCES `customer_list` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `product_list` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Carrinhos abandonados';

-- Inserir dados de exemplo
INSERT INTO `upsells` (`name`, `type`, `status`, `title`, `description`, `button_text`, `discount_rules`, `products`, `delay_minutes`, `expiry_hours`) VALUES
('Desconto Progressivo - Desistência', 'abandonment', 1, 'Não perca esta oportunidade!', 'Você estava prestes a comprar cotas. Que tal aproveitar um desconto especial baseado na quantidade?', 'Aproveitar Desconto', '[{"min_qty":50,"discount":20},{"min_qty":100,"discount":30},{"min_qty":200,"discount":40}]', '[]', 5, 24),
('Oferta Especial - Pós Compra', 'post_purchase', 1, 'Parabéns pela sua compra!', 'Você acabou de comprar cotas! Que tal aumentar suas chances com mais cotas com desconto?', 'Comprar Mais Cotas', '[{"min_qty":25,"discount":15},{"min_qty":50,"discount":25},{"min_qty":100,"discount":35}]', '[]', 2, 12);
