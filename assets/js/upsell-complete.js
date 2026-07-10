/**
 * Sistema Completo de Upsell
 * - Modal de Desistência (quando usuário sai da página)
 * - Modal Pós-Compra (após concluir compra)
 */

class CompleteUpsellSystem {
    constructor() {
        this.isPurchasePage = window.location.pathname.includes('/compra/');
        this.isCheckoutPage = window.location.pathname.includes('/checkout') || window.location.pathname.includes('/pagamento');
        this.upsellShown = false;
        this.currentQuantity = 0;
        this.currentPrice = 0;
        this.productName = '';
        this.productId = null;
        this.init();
    }

    init() {
        console.log('Upsell: Sistema iniciado');
        console.log('Upsell: Página de compra:', this.isPurchasePage);
        console.log('Upsell: Página de checkout:', this.isCheckoutPage);
        
        if (this.isPurchasePage) {
            this.initPurchasePage();
        } else if (this.isCheckoutPage) {
            this.initCheckoutPage();
        } else {
            this.initAbandonmentUpsell();
        }
    }

    initPurchasePage() {
        console.log('Upsell: Inicializando página de compra...');
        
        // Monitora quando o modal do WhatsApp é fechado
        this.monitorWhatsAppModal();
        
        // Também monitora saída da página (desistência)
        this.monitorPageExit();
    }

    initCheckoutPage() {
        console.log('Upsell: Inicializando página de checkout...');
        
        // Monitora conclusão da compra
        this.monitorPurchaseCompletion();
    }

    initAbandonmentUpsell() {
        console.log('Upsell: Inicializando upsell de desistência...');
        
        // Monitora saída da página
        this.monitorPageExit();
    }

    monitorWhatsAppModal() {
        console.log('Upsell: Monitorando modal do WhatsApp...');
        
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                    const modal = document.getElementById('paymentModal');
                    if (modal && modal.style.display === 'none') {
                        console.log('Upsell: Modal do WhatsApp fechado via atributo style, exibindo upsell pós-compra...');
                        setTimeout(() => {
                            this.showUpsell('post_purchase');
                        }, 1000);
                    }
                }
            });
        });

        const modal = document.getElementById('paymentModal');
        if (modal) {
            console.log('Upsell: Modal do WhatsApp encontrado, iniciando observação...');
            observer.observe(modal, { attributes: true });
        } else {
            console.log('Upsell: Modal do WhatsApp não encontrado, aguardando...');
            // Se não encontrar o modal, tenta novamente após 2 segundos
            setTimeout(() => {
                this.monitorWhatsAppModal();
            }, 2000);
        }

        // Monitora cliques em botões de fechar
        const closeButtons = document.querySelectorAll('[data-bs-dismiss="modal"], .btn-close, .close, button[data-dismiss="modal"]');
        console.log('Upsell: Encontrados', closeButtons.length, 'botões de fechar');
        
        closeButtons.forEach((button, index) => {
            button.addEventListener('click', () => {
                console.log('Upsell: Botão de fechar clicado (índice:', index, '), exibindo upsell pós-compra...');
                setTimeout(() => {
                    this.showUpsell('post_purchase');
                }, 1000);
            });
        });

        // Monitora cliques no botão "Fechar" específico
        const fecharButton = document.querySelector('button[data-bs-dismiss="modal"]');
        if (fecharButton) {
            fecharButton.addEventListener('click', () => {
                console.log('Upsell: Botão "Fechar" clicado, exibindo upsell pós-compra...');
                setTimeout(() => {
                    this.showUpsell('post_purchase');
                }, 1000);
            });
        }
    }

    monitorPurchaseCompletion() {
        // Monitora mudanças na URL ou elementos que indicam compra concluída
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'childList') {
                    // Procura por elementos que indicam compra concluída
                    const successElements = document.querySelectorAll('.success, .completed, .order-success');
                    if (successElements.length > 0) {
                        console.log('Upsell: Compra concluída detectada, exibindo upsell...');
                        setTimeout(() => {
                            this.showUpsell('post_purchase');
                        }, 2000);
                    }
                }
            });
        });

        observer.observe(document.body, { childList: true, subtree: true });

        // Monitora mudanças na URL
        let currentUrl = window.location.href;
        setInterval(() => {
            if (window.location.href !== currentUrl) {
                currentUrl = window.location.href;
                if (currentUrl.includes('/compra/')) {
                    console.log('Upsell: Redirecionamento para página de compra detectado...');
                    setTimeout(() => {
                        this.showUpsell('post_purchase');
                    }, 2000);
                }
            }
        }, 1000);
    }

    monitorPageExit() {
        // Detecta quando o usuário está saindo da página
        let exitIntent = false;
        
        // Detecta movimento do mouse para fora da página
        document.addEventListener('mouseleave', (e) => {
            if (e.clientY <= 0 && !exitIntent) {
                exitIntent = true;
                console.log('Upsell: Intenção de saída detectada...');
                setTimeout(() => {
                    this.showUpsell('abandonment');
                }, 500);
            }
        });

        // Detecta tecla ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !exitIntent) {
                exitIntent = true;
                console.log('Upsell: Tecla ESC pressionada...');
                setTimeout(() => {
                    this.showUpsell('abandonment');
                }, 500);
            }
        });

        // Detecta antes de sair da página
        window.addEventListener('beforeunload', () => {
            if (!exitIntent) {
                console.log('Upsell: Usuário saindo da página...');
                this.showUpsell('abandonment');
            }
        });
    }

    async showUpsell(type = 'post_purchase') {
        // Para pós-compra, sempre mostra (não bloqueia)
        if (type !== 'post_purchase' && this.upsellShown) {
            console.log('Upsell: Já foi mostrado');
            return;
        }
        
        try {
            // Extrai dados da compra atual
            await this.extractPurchaseData();
            
            console.log('Upsell: Buscando configurações para', type);
            const response = await fetch('/api/upsell-config.php');
            const config = await response.json();
            
            console.log('Upsell: Resposta da API:', config);
            
            if (config.success) {
                console.log('Upsell: Configurações carregadas:', config.config);
                this.upsellShown = true;
                this.displayUpsellModal(config.config, type);
            } else {
                console.log('Upsell: Erro ao carregar configurações:', config.message);
                // Mostra modal com configurações padrão
                this.displayUpsellModal({
                    abandonment_rules: [
                        {min_qty: 50, discount: 20},
                        {min_qty: 100, discount: 30},
                        {min_qty: 200, discount: 40}
                    ],
                    post_purchase_rules: [
                        {min_qty: 25, discount: 15},
                        {min_qty: 50, discount: 25},
                        {min_qty: 100, discount: 35}
                    ]
                }, type);
            }
        } catch (error) {
            console.log('Upsell: Erro ao buscar configurações:', error);
            // Mostra modal com configurações padrão
            this.displayUpsellModal({
                abandonment_rules: [
                    {min_qty: 50, discount: 20},
                    {min_qty: 100, discount: 30},
                    {min_qty: 200, discount: 40}
                ],
                post_purchase_rules: [
                    {min_qty: 25, discount: 15},
                    {min_qty: 50, discount: 25},
                    {min_qty: 100, discount: 35}
                ]
            }, type);
        }
    }

    async extractPurchaseData() {
        // Extrai quantidade atual
        const quantityElements = document.querySelectorAll('.item .title');
        quantityElements.forEach(element => {
            if (element.textContent.includes('Cota(s)')) {
                const quantityText = element.textContent;
                this.currentQuantity = parseInt(quantityText.match(/\d+/)[0]) || 0;
            }
        });

        // Extrai valor atual
        const valueElements = document.querySelectorAll('.result');
        valueElements.forEach(element => {
            if (element.textContent.includes('R$')) {
                const valueText = element.textContent;
                this.currentPrice = parseFloat(valueText.replace('R$', '').replace(',', '.')) || 0;
            }
        });

        // Extrai nome do produto
        const productElement = document.querySelector('.SorteioTpl_title__3RLtu a');
        if (productElement) {
            this.productName = productElement.textContent || '';
        }

        // Extrai product_id da URL ou da página
        this.productId = await this.extractProductIdFromPage();

        console.log('Upsell: Dados extraídos:', {
            quantity: this.currentQuantity,
            price: this.currentPrice,
            product: this.productName,
            productId: this.productId
        });
    }

    calculateUpsellOffer(config, type) {
        const rules = type === 'abandonment' ? config.abandonment_rules : config.post_purchase_rules;
        let bestOffer = null;
        let maxDiscount = 0;

        rules.forEach(rule => {
            if (this.currentQuantity >= rule.min_qty && rule.discount > maxDiscount) {
                maxDiscount = rule.discount;
                bestOffer = rule;
            }
        });

        if (bestOffer) {
            const additionalQuantity = Math.max(50, this.currentQuantity);
            const discountPercent = bestOffer.discount;
            const originalPrice = this.currentPrice / this.currentQuantity;
            const discountedPrice = originalPrice * (1 - discountPercent / 100);
            const totalNewPrice = discountedPrice * additionalQuantity;

            return {
                additionalQuantity,
                discountPercent,
                originalPrice,
                discountedPrice,
                totalNewPrice
            };
        }

        return null;
    }

    displayUpsellModal(config, type) {
        const modal = document.createElement('div');
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 10001;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        `;

        const offer = this.calculateUpsellOffer(config, type);
        
        const title = type === 'abandonment' ? '🚨 Não perca essa chance!' : '🎉 Oferta Exclusiva para Você!';
        const subtitle = type === 'abandonment' ? 'Você estava prestes a perder esta oportunidade incrível!' : 'Que tal levar mais cotas com um super desconto?';

        const offerHtml = offer ? `
            <div style="background: #fffbe6; border: 1px solid #fcd34d; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
                <p style="color: #4b5563; font-size: 1.1em;">
                    ${subtitle}
                </p>
                <p style="color: #4b5563; font-size: 1em;">
                    Leve mais cotas com <strong style="color: #d97706;">${offer.discountPercent}% OFF</strong>!
                </p>
                <p style="color: #4b5563; font-size: 1em;">
                    De <strong style="text-decoration: line-through;">R$ ${offer.originalPrice.toFixed(2).replace('.', ',')}</strong> por apenas <strong style="color: #10b981; font-size: 1.2em;">R$ ${offer.discountedPrice.toFixed(2).replace('.', ',')}</strong> por cota!
                </p>
            </div>
        ` : `
            <p style="color: #6b7280; margin-bottom: 20px;">Não há ofertas de upsell disponíveis no momento.</p>
        `;

        modal.innerHTML = `
            <div style="background: white; border-radius: 12px; max-width: 500px; width: 90%; max-height: 80vh; overflow-y: auto; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);">
                <div style="padding: 30px; text-align: center;">
                    <h2 style="color: #7c3aed; margin-bottom: 15px;">${title}</h2>
                    ${offerHtml}
                    
                    <!-- Seletor de Quantidade -->
                    <div style="margin: 20px 0; display: flex; align-items: center; justify-content: center; gap: 15px;">
                        <div style="display: flex; align-items: center; background: #f3f4f6; border-radius: 8px; padding: 5px;">
                            <button id="decreaseQty" style="width: 40px; height: 40px; border: none; background: #374151; color: white; border-radius: 50%; cursor: pointer; font-size: 18px; display: flex; align-items: center; justify-content: center;">-</button>
                            <input type="number" id="upsellQuantity" value="${offer ? offer.additionalQuantity : 50}" min="1" max="1000" 
                                   style="width: 80px; height: 40px; text-align: center; border: none; background: white; border-radius: 4px; font-size: 16px; font-weight: bold; margin: 0 10px;">
                            <button id="increaseQty" style="width: 40px; height: 40px; border: none; background: #374151; color: white; border-radius: 50%; cursor: pointer; font-size: 18px; display: flex; align-items: center; justify-content: center;">+</button>
                        </div>
                    </div>
                    
                    <!-- Preço Total -->
                    <div id="totalPrice" style="margin: 15px 0; font-size: 18px; font-weight: bold; color: #10b981;">
                        Total: R$ ${offer ? offer.totalNewPrice.toFixed(2).replace('.', ',') : '0,00'}
                    </div>
                    
                    <div style="display: flex; gap: 15px; justify-content: center;">
                        <button id="continueUpsellBtn" 
                                style="background: #10b981; color: white; padding: 15px 30px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; font-size: 16px; display: flex; align-items: center; gap: 8px;">
                            <span>→</span> Participar
                        </button>
                        <button onclick="this.closest('.upsell-modal').remove()" 
                                style="background: #6b7280; color: white; padding: 12px 24px; border: none; border-radius: 8px; cursor: pointer;">
                            Não, obrigado
                        </button>
                    </div>
                </div>
            </div>
        `;

        modal.className = 'upsell-modal';
        document.body.appendChild(modal);

        // Adiciona eventos para o seletor de quantidade
        if (offer) {
            const quantityInput = document.getElementById('upsellQuantity');
            const decreaseBtn = document.getElementById('decreaseQty');
            const increaseBtn = document.getElementById('increaseQty');
            const totalPriceDiv = document.getElementById('totalPrice');
            
            // Função para atualizar o preço total
            const updateTotalPrice = () => {
                const quantity = parseInt(quantityInput.value) || 1;
                const totalPrice = offer.discountedPrice * quantity;
                totalPriceDiv.textContent = `Total: R$ ${totalPrice.toFixed(2).replace('.', ',')}`;
            };
            
            // Event listeners para os botões
            decreaseBtn.addEventListener('click', () => {
                const currentValue = parseInt(quantityInput.value) || 1;
                if (currentValue > 1) {
                    quantityInput.value = currentValue - 1;
                    updateTotalPrice();
                }
            });
            
            increaseBtn.addEventListener('click', () => {
                const currentValue = parseInt(quantityInput.value) || 1;
                quantityInput.value = currentValue + 1;
                updateTotalPrice();
            });
            
            // Event listener para input manual
            quantityInput.addEventListener('input', updateTotalPrice);
            
            // Adiciona evento para o botão "Participar"
            document.getElementById('continueUpsellBtn').addEventListener('click', () => {
                const selectedQuantity = parseInt(quantityInput.value) || 1;
                const updatedOffer = {
                    ...offer,
                    additionalQuantity: selectedQuantity,
                    totalNewPrice: offer.discountedPrice * selectedQuantity
                };
                this.processUpsellOrder(updatedOffer, type);
            });
        }

        // Auto-close após 30 segundos
        setTimeout(() => {
            if (modal.parentNode) {
                modal.remove();
                console.log('Upsell: Modal fechado automaticamente.');
            }
        }, 30000);
    }

    async processUpsellOrder(offer, type) {
        console.log('=== INICIANDO PROCESSAMENTO DE UPSELL ===');
        console.log('Dados do upsell:', offer);
        console.log('Tipo:', type);
        console.log('Product ID:', this.productId);
        console.log('Current Quantity:', this.currentQuantity);
        
        try {
            if (!this.productId) {
                throw new Error('ID do produto não encontrado');
            }

            // Mostra loading
            const continueBtn = document.getElementById('continueUpsellBtn');
            if (continueBtn) {
                continueBtn.innerHTML = '⏳ Processando...';
                continueBtn.disabled = true;
            }

            // Envia dados para a API que cria o pedido automaticamente
            const formData = new FormData();
            formData.append('product_id', this.productId);
            formData.append('quantity', offer.additionalQuantity);
            formData.append('discount', offer.discountPercent);
            formData.append('cpf', ''); // CPF removido
            formData.append('original_quantity', this.currentQuantity);
            formData.append('upsell_type', type);

            console.log('=== DADOS ENVIADOS PARA API ===');
            console.log('product_id:', this.productId);
            console.log('quantity:', offer.additionalQuantity);
            console.log('discount:', offer.discountPercent);
            console.log('original_quantity:', this.currentQuantity);
            console.log('upsell_type:', type);

            console.log('=== FAZENDO REQUISIÇÃO PARA API ===');
            console.log('URL:', '/api/upsell-debug.php');
            console.log('Método:', 'POST');

            const response = await fetch('/api/upsell-debug.php', {
                method: 'POST',
                body: formData
            });

            console.log('=== RESPOSTA RECEBIDA ===');
            console.log('Status:', response.status);
            console.log('Status Text:', response.statusText);
            console.log('Headers:', Object.fromEntries(response.headers.entries()));
            console.log('OK:', response.ok);

            // Verifica se a resposta é válida
            if (!response.ok) {
                console.error('=== ERRO HTTP DETECTADO ===');
                console.error('Status:', response.status);
                console.error('Status Text:', response.statusText);
                
                // Tentar obter o texto da resposta mesmo com erro
                const errorText = await response.text();
                console.error('Conteúdo da resposta de erro:', errorText);
                
                throw new Error(`Erro HTTP: ${response.status} - ${response.statusText}`);
            }

            const responseText = await response.text();
            console.log('=== CONTEÚDO DA RESPOSTA ===');
            console.log('Resposta completa:', responseText);
            
            let result;
            try {
                result = JSON.parse(responseText);
                console.log('=== JSON DECODIFICADO ===');
                console.log('Resultado:', result);
            } catch (e) {
                console.error('=== ERRO AO DECODIFICAR JSON ===');
                console.error('Erro:', e);
                console.error('Texto que causou erro:', responseText);
                throw new Error('Resposta inválida da API - não é JSON válido');
            }

            if (result.success) {
                console.log('=== PEDIDO CRIADO COM SUCESSO ===');
                console.log('Dados do pedido:', result.data);
                
                // Mostra sucesso
                if (continueBtn) {
                    continueBtn.innerHTML = '✅ Pedido Criado!';
                    continueBtn.style.background = '#10b981';
                }
                
                // Aguarda 2 segundos e redireciona para a página do pedido
                setTimeout(() => {
                    console.log('=== REDIRECIONANDO ===');
                    console.log('URL de destino:', result.data.redirect_url);
                    window.location.href = result.data.redirect_url;
                }, 2000);
                
            } else {
                console.error('=== ERRO NA RESPOSTA DA API ===');
                console.error('Mensagem de erro:', result.message);
                throw new Error(result.message || 'Erro ao criar pedido de upsell');
            }

        } catch (error) {
            console.error('=== ERRO GERAL ===');
            console.error('Tipo do erro:', error.constructor.name);
            console.error('Mensagem:', error.message);
            console.error('Stack trace:', error.stack);
            
            // Restaura botão
            const continueBtn = document.getElementById('continueUpsellBtn');
            if (continueBtn) {
                continueBtn.innerHTML = 'Continuar →';
                continueBtn.disabled = false;
            }
            
            alert('Erro ao criar pedido: ' + error.message);
        }
    }

    async extractProductIdFromPage() {
        console.log('Upsell: Extraindo product_id da página...');
        
        // Primeiro, tenta extrair da URL atual
        const urlParams = new URLSearchParams(window.location.search);
        const productIdFromUrl = urlParams.get('id');
        if (productIdFromUrl && productIdFromUrl !== '0') {
            console.log('Upsell: Product ID encontrado na URL:', productIdFromUrl);
            return productIdFromUrl;
        }

        // Tenta extrair da URL atual (pathname)
        const pathMatch = window.location.pathname.match(/\/compra\/(.+)/);
        if (pathMatch) {
            console.log('Upsell: Token de compra encontrado:', pathMatch[1]);
            // Busca o product_id pelo token da compra
            const productId = await this.getProductIdByOrderToken(pathMatch[1]);
            if (productId && productId !== '0') {
                return productId;
            }
        }

        // Se não encontrou na URL, tenta extrair do link do produto
        const productLink = document.querySelector('.SorteioTpl_title__3RLtu a');
        if (productLink) {
            const href = productLink.getAttribute('href');
            console.log('Upsell: Link do produto encontrado:', href);
            const match = href.match(/\/campanha\/(.+)/);
            if (match) {
                console.log('Upsell: Slug do produto encontrado:', match[1]);
                const productId = await this.getProductIdBySlug(match[1]);
                if (productId && productId !== '0') {
                    return productId;
                }
            }
        }

        // Tenta extrair de outros elementos da página
        const productElements = document.querySelectorAll('[data-product-id], .product-id, #product-id');
        for (const element of productElements) {
            const productId = element.getAttribute('data-product-id') || element.textContent;
            if (productId && !isNaN(productId) && productId !== '0') {
                console.log('Upsell: Product ID encontrado em elemento:', productId);
                return productId;
            }
        }

        // Tenta extrair de elementos com informações do produto
        const productInfoElements = document.querySelectorAll('*');
        for (const element of productInfoElements) {
            const text = element.textContent || '';
            const productIdMatch = text.match(/produto[:\s]*(\d+)/i) || text.match(/id[:\s]*(\d+)/i);
            if (productIdMatch && productIdMatch[1] && productIdMatch[1] !== '0') {
                console.log('Upsell: Product ID encontrado no texto:', productIdMatch[1]);
                return productIdMatch[1];
            }
        }

        // Se não encontrou nenhum ID válido, busca um produto ativo
        console.log('Upsell: Product ID não encontrado, buscando produto ativo...');
        try {
            const response = await fetch('/api/get-active-product.php');
            const result = await response.json();
            if (result.success) {
                console.log('Upsell: Produto ativo encontrado:', result.product_id);
                return result.product_id;
            }
        } catch (error) {
            console.log('Upsell: Erro ao buscar produto ativo:', error);
        }
        
        console.log('Upsell: Usando padrão: 1');
        return '1';
    }

    async getProductIdByOrderToken(token) {
        try {
            console.log('Upsell: Buscando product_id pelo token:', token);
            const response = await fetch(`/api/get-product-by-token.php?token=${encodeURIComponent(token)}`);
            const result = await response.json();
            console.log('Upsell: Resposta da API:', result);
            return result.success ? result.product_id : '1';
        } catch (error) {
            console.log('Upsell: Erro ao obter ID do produto pelo token:', error);
            return '1';
        }
    }

    async getProductIdBySlug(slug) {
        try {
            console.log('Upsell: Buscando product_id pelo slug:', slug);
            const response = await fetch(`/api/get-product-id.php?slug=${encodeURIComponent(slug)}`);
            const result = await response.json();
            console.log('Upsell: Resposta da API:', result);
            return result.success ? result.product_id : '1';
        } catch (error) {
            console.log('Upsell: Erro ao obter ID do produto pelo slug:', error);
            return '1';
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    new CompleteUpsellSystem();
});
