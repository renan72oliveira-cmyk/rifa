# Sistema de Upsells com Desconto Progressivo

Sistema completo de upsells para plataformas de sorteios, com desconto progressivo baseado na quantidade de cotas e painel administrativo completo.

## 🚀 Funcionalidades

### ✅ Implementadas

- **Upsell de Desistência**: Captura carrinhos abandonados e oferece descontos progressivos
- **Upsell Pós-Compra**: Oferece mais cotas com desconto após compras realizadas
- **Desconto Progressivo**: Sistema configurável baseado na quantidade de cotas (ex: 50+ cotas = 20% OFF, 150+ cotas = 30% OFF)
- **Painel Administrativo**: Interface completa para configurar upsells
- **Sistema de Rastreamento**: Acompanhamento completo de visualizações, cliques e conversões
- **Dashboard de Estatísticas**: Relatórios detalhados com gráficos
- **Emails Automáticos**: Envio automático de upsells por email
- **Cron Jobs**: Processamento automático de upsells
- **Interface Responsiva**: Design moderno e mobile-friendly

## 📁 Estrutura de Arquivos

```
admin/
├── upsells/
│   ├── index.php              # Lista de upsells
│   ├── create_upsell.php      # Criar novo upsell
│   ├── edit_upsell.php        # Editar upsell
│   ├── stats.php              # Dashboard de estatísticas
│   └── create_table.sql       # SQL para criar tabelas
├── cron_upsells.php           # Cron job para processar upsells
└── inc/
    ├── header.php             # Cabeçalho do admin
    └── sidebar.php            # Menu lateral

classes/
└── UpsellManager.php          # Classe principal para gerenciar upsells

api/
└── upsell_track.php           # API para rastrear ações dos upsells

assets/js/
└── upsell-modal.js            # Modal JavaScript para exibir upsells

upsell_abandonment.php          # Processamento de upsells de desistência
upsell_post_purchase.php        # Processamento de upsells pós-compra
upsell_redirect.php             # Redirecionamento para upsells
upsell_page.php                 # Página de exibição do upsell
upsell_success.php              # Página de sucesso da compra
```

## 🛠️ Instalação

### 1. Criar Tabelas no Banco de Dados

Execute o SQL do arquivo `admin/upsells/create_table.sql`:

```sql
-- Execute este SQL no seu banco de dados
-- As tabelas serão criadas automaticamente
```

### 2. Configurar Permissões

Certifique-se de que os arquivos têm as permissões corretas:

```bash
chmod 755 admin/upsells/
chmod 644 admin/upsells/*.php
chmod 644 classes/UpsellManager.php
chmod 644 api/upsell_track.php
```

### 3. Configurar Cron Job

Adicione ao crontab para executar a cada 5 minutos:

```bash
# Editar crontab
crontab -e

# Adicionar linha (ajuste o caminho conforme necessário)
*/5 * * * * /usr/bin/php /caminho/para/seu/site/admin/cron_upsells.php?key=upsell_cron_2024
```

### 4. Incluir JavaScript no Frontend

Adicione ao seu template principal:

```html
<script src="<?php echo BASE_URL; ?>assets/js/upsell-modal.js"></script>
```

## 📊 Como Usar

### 1. Configurar Upsells

1. Acesse o painel administrativo
2. Vá em **Upsells** > **Novo Upsell**
3. Configure:
   - **Nome**: Identificação do upsell
   - **Tipo**: Desistência ou Pós-Compra
   - **Título**: Título da oferta
   - **Descrição**: Descrição da oferta
   - **Regras de Desconto**: Configure os percentuais por quantidade
   - **Produtos**: Selecione quais produtos podem receber upsell
   - **Delay**: Tempo para exibir após a ação
   - **Expiração**: Tempo de validade da oferta

### 2. Exemplo de Configuração

**Upsell de Desistência:**
- Nome: "Desconto Progressivo - Desistência"
- Tipo: Desistência
- Título: "Não perca esta oportunidade!"
- Descrição: "Você estava prestes a comprar cotas. Que tal aproveitar um desconto especial?"
- Regras:
  - 50+ cotas = 20% OFF
  - 100+ cotas = 30% OFF
  - 200+ cotas = 40% OFF
- Delay: 5 minutos
- Expiração: 24 horas

**Upsell Pós-Compra:**
- Nome: "Oferta Especial - Pós Compra"
- Tipo: Pós-Compra
- Título: "Parabéns pela sua compra!"
- Descrição: "Você acabou de comprar cotas! Que tal aumentar suas chances com mais cotas?"
- Regras:
  - 25+ cotas = 15% OFF
  - 50+ cotas = 25% OFF
  - 100+ cotas = 35% OFF
- Delay: 2 minutos
- Expiração: 12 horas

### 3. Monitorar Performance

Acesse **Upsells** > **Estatísticas** para ver:
- Total de upsells exibidos
- Taxa de clique
- Taxa de conversão
- Receita gerada
- Gráficos de performance
- Insights e recomendações

## 🔧 Configurações Avançadas

### Personalizar Emails

Os templates de email estão nos arquivos:
- `upsell_abandonment.php` (função `sendAbandonmentUpsellEmail`)
- `upsell_post_purchase.php` (função `sendPostPurchaseUpsellEmail`)

### Personalizar Interface

O modal JavaScript está em `assets/js/upsell-modal.js` e pode ser customizado conforme necessário.

### Integração com Sistema de Pedidos

Para integrar com seu sistema de pedidos existente, modifique a função de criação de pedidos em `upsell_page.php`.

## 📈 Métricas Importantes

### Taxas de Referência

- **Taxa de Clique**: 5-15% (boa performance)
- **Taxa de Conversão**: 2-8% (boa performance)
- **Receita por Upsell**: Varia conforme o produto e desconto

### Otimizações Recomendadas

1. **Teste diferentes títulos** para melhorar a taxa de clique
2. **Ajuste os descontos** baseado na performance
3. **Monitore horários** de melhor performance
4. **Personalize ofertas** por tipo de cliente

## 🚨 Troubleshooting

### Problemas Comuns

1. **Emails não sendo enviados**
   - Verifique configurações SMTP
   - Confirme se o cron job está rodando

2. **Upsells não sendo exibidos**
   - Verifique se os upsells estão ativos
   - Confirme se o cron job está processando

3. **Estatísticas não atualizando**
   - Verifique se a API de rastreamento está funcionando
   - Confirme se os dados estão sendo salvos no banco

### Logs

Os logs são salvos em:
- `error_log` do PHP para erros gerais
- Console do navegador para erros JavaScript
- Tabela `upsell_history` para rastreamento

## 🔒 Segurança

- Todas as queries usam prepared statements
- Validação de entrada em todos os formulários
- Sanitização de dados de saída
- Verificação de permissões administrativas

## 📞 Suporte

Para dúvidas ou problemas:
1. Verifique os logs de erro
2. Confirme se todas as dependências estão instaladas
3. Teste em ambiente de desenvolvimento primeiro

## 🎯 Próximas Funcionalidades

- [ ] A/B Testing para upsells
- [ ] Segmentação por comportamento de cliente
- [ ] Integração com WhatsApp
- [ ] Push notifications
- [ ] Relatórios mais detalhados
- [ ] API REST completa

---

**Desenvolvido para maximizar conversões e aumentar a receita através de upsells inteligentes! 🚀**
