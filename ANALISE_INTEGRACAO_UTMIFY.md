# 📋 ANÁLISE COMPLETA: Integração API Utmify para Rastreamento de Vendas

## 🎯 OBJETIVO
Implementar integração com API Utmify para rastrear vendas pendentes (waiting_payment) e vendas aprovadas (paid).

---

## 📊 MAPEAMENTO DO SISTEMA ATUAL

### 1. **ONDE OS PEDIDOS SÃO CRIADOS** (Status = 1 = waiting_payment)

#### Arquivos que criam pedidos:
1. **`class/Main.php`** (linha ~1658)
   - Função: `create_order()` ou similar
   - INSERT em `order_list` com `status = '1'` (waiting_payment)
   - Campos: `code`, `customer_id`, `product_name`, `quantity`, `status`, `total_amount`, `order_token`, `order_numbers`, `product_id`, `order_expiration`, `discount_amount`, `date_created`

2. **`class/Master.php`** (linha ~447)
   - INSERT em `order_list` com `status = '1'`
   - Similar ao Main.php

3. **`classes/Master.php`** (linha ~792)
   - INSERT em `order_list` com `status = '1'`

4. **`class/Mister.php`** (linha ~416)
   - INSERT em `order_list` com `status = '1'`

5. **`api/upsell-create-order.php`** (linha ~98)
   - INSERT em `order_list` com `status = 1`

#### Status do sistema:
- **Status 1** = waiting_payment (pedido criado, aguardando pagamento)
- **Status 2** = paid (pedido pago)
- **Status 3** = refunded/cancelled

---

### 2. **ONDE OS PEDIDOS SÃO APROVADOS** (Status = 2 = paid)

#### Arquivo principal: `webhook.php`

**Gateways suportados:**
1. **BlinkyBR V2** (linha ~34)
   - Status: `'paid'`
   - Atualiza: `status = '2'`, `date_updated = payment_date`

2. **SafePay** (linha ~148)
   - Status: `'PAID'`
   - Atualiza: `status = '2'`, `date_updated = payment_date`

3. **BlinkyBR** (linha ~238)
   - Status: `'APPROVED'`
   - Atualiza: `status = '2'`, `date_updated = payment_date`

4. **MercadoPago** (linha ~342)
   - Status: `'approved'`
   - Atualiza: `status = '2'`, `date_updated = payment_date`

5. **OpenPix** (linha ~427)
   - Status: `'COMPLETED'`
   - Atualiza: `status = '2'`, `date_updated = payment_date`

6. **Pay2M** (linha ~505)
   - Status: `'paid'`
   - Atualiza: `status = '2'`, `date_updated = payment_date`

7. **Paggue** (linha ~590)
   - Status: `'1'`
   - Atualiza: `status = '2'`, `date_updated = payment_date`

8. **Gerencianet** (linha ~663)
   - Atualiza: `status = '2'`, `date_updated = payment_date`

**Padrão comum em todos os webhooks:**
```php
if ($status_order == '1') {  // Se pedido está pendente
    $sql_ol = 'UPDATE order_list SET status = \'2\', date_updated = \'' . $payment_date . '\' WHERE id = \'' . $pedido_id . '\'';
    // ... atualiza estoque, comissão afiliado, envia email
    send_event_pixel('Purchase', $dados);
}
```

---

### 3. **ESTRUTURA DE DADOS DISPONÍVEIS**

#### Tabela `order_list`:
- `id` - ID do pedido
- `code` - Código do pedido
- `customer_id` - ID do cliente
- `product_id` - ID do produto
- `product_name` - Nome do produto
- `quantity` - Quantidade
- `total_amount` - Valor total (em reais)
- `status` - Status (1=waiting, 2=paid, 3=refunded)
- `order_token` - Token único do pedido
- `payment_method` - Método de pagamento (pix, credit_card, etc)
- `date_created` - Data de criação
- `date_updated` - Data de atualização
- `discount_amount` - Valor do desconto

#### Tabela `customer_list`:
- `id` - ID do cliente
- `firstname` - Nome
- `lastname` - Sobrenome
- `email` - Email
- `phone` - Telefone
- `cpf` - CPF
- **UTMs salvos:**
  - `utm_source`
  - `utm_medium`
  - `utm_campaign`
  - `utm_term`
  - `utm_content`
  - `fbclid`
  - `gclid`

#### Tabela `product_list`:
- `id` - ID do produto
- `name` - Nome do produto
- `price` - Preço unitário
- `slug` - Slug do produto

---

### 4. **MÉTODOS DE PAGAMENTO IDENTIFICADOS**

Baseado no código:
- **PIX**: `'pix'` (maioria dos gateways)
- **Cartão de Crédito**: `'credit_card'` (MercadoPago)
- **Boleto**: `'boleto'` (possível, mas não visto no código)
- **Manual**: `'Manual'` (pagamento manual)

**Mapeamento necessário:**
- `payment_method = 'pix'` → `paymentMethod: 'pix'`
- `payment_method = 'credit_card'` → `paymentMethod: 'credit_card'`
- `payment_method = 'Manual'` → `paymentMethod: 'free_price'` (ou tratar como pix)
- Outros → `paymentMethod: 'pix'` (padrão)

---

## 🔧 O QUE PRECISA SER IMPLEMENTADO

### **1. FUNÇÃO PARA ENVIAR PARA UTMIFY**

**Arquivo:** `settings.php` ou criar `class/Utmify.php`

**Função:** `send_order_to_utmify($order_id, $status)`

**Responsabilidades:**
- Buscar dados completos do pedido (order_list + customer_list + product_list)
- Buscar parâmetros UTM do customer_list
- Converter valores para centavos
- Converter datas para UTC
- Mapear status do sistema para status Utmify
- Mapear payment_method para formato Utmify
- Calcular commission (gatewayFee e userCommission)
- Fazer requisição POST para API Utmify
- Tratar erros e retry

**Parâmetros necessários:**
- `order_id` - ID do pedido
- `status` - Status atual ('waiting_payment' ou 'paid')
- `approved_date` - Data de aprovação (null se waiting_payment)
- `refunded_date` - Data de reembolso (null se não reembolsado)

---

### **2. CONFIGURAÇÃO NO PAINEL ADMIN**

**Arquivo:** `admin/settings/index.php` ou similar

**Adicionar campo:**
- `utmify_api_token` - Token da API Utmify
- `utmify_enable` - Habilitar/desabilitar integração
- `utmify_platform_name` - Nome da plataforma (ex: "RifaSystem")

**Localização:** Aba "Integrações" ou "Utmify"

---

### **3. INTEGRAÇÃO NA CRIAÇÃO DE PEDIDOS**

**Arquivos a modificar:**
1. `class/Main.php` (após INSERT do pedido)
2. `class/Master.php` (após INSERT do pedido)
3. `classes/Master.php` (após INSERT do pedido)
4. `class/Mister.php` (após INSERT do pedido)
5. `api/upsell-create-order.php` (após INSERT do pedido)

**Ação:**
Após criar pedido com sucesso (status = 1):
```php
if ($insert && $oid) {
    // ... código existente ...
    
    // Enviar para Utmify (waiting_payment)
    if ($_settings->info('utmify_enable') == 1 && !empty($_settings->info('utmify_api_token'))) {
        send_order_to_utmify($oid, 'waiting_payment', null, null);
    }
}
```

---

### **4. INTEGRAÇÃO NOS WEBHOOKS DE PAGAMENTO**

**Arquivo:** `webhook.php`

**Modificar TODOS os gateways:**
1. BlinkyBR V2 (linha ~94)
2. SafePay (linha ~207)
3. BlinkyBR (linha ~294)
4. MercadoPago (linha ~399)
5. OpenPix (linha ~477)
6. Pay2M (linha ~562)
7. Paggue (linha ~636)
8. Gerencianet (linha ~718)

**Ação:**
Após atualizar status para '2' (paid):
```php
if ($status_order == '1') {
    // ... código existente de atualização ...
    
    // Enviar para Utmify (paid)
    if ($_settings->info('utmify_enable') == 1 && !empty($_settings->info('utmify_api_token'))) {
        send_order_to_utmify($pedido_id, 'paid', $payment_date, null);
    }
}
```

---

### **5. MAPEAMENTO DE STATUS**

**Sistema → Utmify:**
- `status = 1` → `'waiting_payment'`
- `status = 2` → `'paid'`
- `status = 3` → `'refunded'` (se implementado)

---

### **6. MAPEAMENTO DE PAYMENT METHOD**

**Sistema → Utmify:**
- `'pix'` → `'pix'`
- `'credit_card'` → `'credit_card'`
- `'Manual'` → `'free_price'` ou `'pix'`
- Outros → `'pix'` (padrão)

---

### **7. CÁLCULO DE COMMISSION**

**Necessário calcular:**
- `totalPriceInCents` = `total_amount * 100`
- `gatewayFeeInCents` = Taxa do gateway (precisa configurar ou calcular)
- `userCommissionInCents` = `totalPriceInCents - gatewayFeeInCents`

**Opções:**
1. **Configurar taxa fixa no admin** (ex: 3% + R$ 1,00)
2. **Calcular baseado no gateway** (cada gateway tem taxa diferente)
3. **Simplificar:** `gatewayFeeInCents = 0`, `userCommissionInCents = totalPriceInCents`

**Recomendação:** Opção 3 (simplificada) ou adicionar campo no admin para configurar taxa.

---

### **8. CONVERSÃO DE DATAS**

**Problema:** Sistema usa timezone `America/Sao_Paulo`, Utmify precisa UTC.

**Solução:**
```php
// Converter para UTC
$date_utc = gmdate('Y-m-d H:i:s', strtotime($date_local));
```

**Datas necessárias:**
- `createdAt` - `date_created` convertido para UTC
- `approvedDate` - `date_updated` convertido para UTC (se paid) ou null
- `refundedAt` - null (se não reembolsado) ou data de reembolso em UTC

---

### **9. TRATAMENTO DE ERROS E RETRY**

**Implementar:**
- Log de erros
- Retry automático (3 tentativas)
- Fila de pedidos falhados (opcional)
- Notificação de erros (opcional)

---

### **10. TRACKING PARAMETERS**

**Fonte:** Tabela `customer_list` (já salvos no registro)

**Campos:**
- `utm_source` → `utm_source`
- `utm_medium` → `utm_medium`
- `utm_campaign` → `utm_campaign`
- `utm_content` → `utm_content`
- `utm_term` → `utm_term`
- `src` → null (não temos)
- `sck` → null (não temos)

**Nota:** Se cliente não tiver UTMs salvos, enviar todos como `null`.

---

## 📝 CHECKLIST DE IMPLEMENTAÇÃO

### **Fase 1: Preparação**
- [ ] Criar função `send_order_to_utmify()` em `settings.php`
- [ ] Adicionar campos no admin: `utmify_api_token`, `utmify_enable`, `utmify_platform_name`
- [ ] Adicionar campo opcional: `utmify_gateway_fee_percent` e `utmify_gateway_fee_fixed`

### **Fase 2: Integração na Criação**
- [ ] Modificar `class/Main.php` - adicionar chamada após criar pedido
- [ ] Modificar `class/Master.php` - adicionar chamada após criar pedido
- [ ] Modificar `classes/Master.php` - adicionar chamada após criar pedido
- [ ] Modificar `class/Mister.php` - adicionar chamada após criar pedido
- [ ] Modificar `api/upsell-create-order.php` - adicionar chamada após criar pedido

### **Fase 3: Integração nos Webhooks**
- [ ] Modificar `webhook.php` - BlinkyBR V2
- [ ] Modificar `webhook.php` - SafePay
- [ ] Modificar `webhook.php` - BlinkyBR
- [ ] Modificar `webhook.php` - MercadoPago
- [ ] Modificar `webhook.php` - OpenPix
- [ ] Modificar `webhook.php` - Pay2M
- [ ] Modificar `webhook.php` - Paggue
- [ ] Modificar `webhook.php` - Gerencianet

### **Fase 4: Testes**
- [ ] Testar criação de pedido (waiting_payment)
- [ ] Testar aprovação de pedido (paid)
- [ ] Testar com diferentes gateways
- [ ] Testar com/sem parâmetros UTM
- [ ] Testar tratamento de erros

---

## ⚠️ PONTOS DE ATENÇÃO

1. **Valores em Centavos:** Sempre multiplicar por 100
2. **Datas UTC:** Sempre converter para UTC
3. **createdAt:** Deve ser sempre a mesma data (mesmo ao atualizar status)
4. **Commission:** `userCommissionInCents` não pode ser 0 (exceto se realmente não recebeu)
5. **Retry:** Implementar retry para falhas de rede
6. **Logs:** Registrar todas as requisições (sucesso e erro)
7. **Performance:** Não bloquear criação de pedido se Utmify falhar
8. **Test Mode:** Suportar `isTest: true` para testes

---

## 🎯 RESULTADO ESPERADO

✅ **Pedidos criados** (status = 1) são enviados para Utmify com `status: 'waiting_payment'`  
✅ **Pedidos aprovados** (status = 2) são atualizados na Utmify com `status: 'paid'`  
✅ **Parâmetros UTM** são enviados corretamente  
✅ **Dados do cliente** são enviados completos  
✅ **Dados do produto** são enviados corretos  
✅ **Commission** é calculada e enviada  
✅ **Datas** estão em UTC  
✅ **Valores** estão em centavos  

---

## 📌 PRÓXIMOS PASSOS

1. Criar função `send_order_to_utmify()`
2. Adicionar configurações no admin
3. Integrar na criação de pedidos
4. Integrar nos webhooks
5. Testar completamente

---

**Fim da Análise**

