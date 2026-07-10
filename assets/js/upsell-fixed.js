/**
 * Sistema de Upsell Corrigido - Sem Conflitos de Modal
 */

class FixedUpsellSystem {
    constructor() {
        this.isPurchasePage = window.location.pathname.includes('/compra/');
        this.upsellShown = false;
        this.whatsappModalClosed = false;
        this.currentQuantity = 0;
        this.currentPrice = 0;
        this.productName = '';
        this.productId = null;
        this.inactivityTimeout = 300000; // Padrão: 5 minutos em milissegundos
        this.init();
    }

    async init() {
        if (!this.isPurchasePage) {
            console.log('Upsell: Não é uma página de compra');
            return;
        }
        console.log('Upsell: Página de compra detectada, iniciando monitoramento...');
        
        // Carrega configurações do banco de dados
        await this.loadConfig();
        
        this.monitorWhatsAppModal();
        this.monitorPageExit();
    }

    async loadConfig() {
        try {
            console.log('Upsell: Carregando configurações do banco de dados...');
            const response = await fetch('/api/upsell-config.php');
            const data = await response.json();
            
            if (data.success) {
                console.log('Upsell: Configurações carregadas:', data.config);
                
                // Atualiza tempo de inatividade se disponível
                if (data.config.inactivity_timeout) {
                    this.inactivityTimeout = data.config.inactivity_timeout;
                    console.log('Upsell: Tempo de inatividade configurado:', this.inactivityTimeout + 'ms');
                }
                
                // Inicia monitoramento de inatividade com tempo configurado
                this.monitorUserInactivity();
            } else {
                console.error('Upsell: Erro ao carregar configurações:', data.message);
                // Usa configurações padrão e inicia monitoramento
                this.monitorUserInactivity();
            }
        } catch (error) {
            console.error('Upsell: Erro ao carregar configurações:', error);
            // Usa configurações padrão e inicia monitoramento
            this.monitorUserInactivity();
        }
    }

    monitorWhatsAppModal() {
        console.log('Upsell: Monitorando modal do WhatsApp...');
        
        // Aguarda o modal aparecer
        const checkModal = () => {
            const modal = document.getElementById('paymentModal');
            if (modal) {
                console.log('Upsell: Modal do WhatsApp encontrado');
                this.setupWhatsAppModalListeners(modal);
            } else {
                console.log('Upsell: Modal do WhatsApp não encontrado, aguardando...');
                setTimeout(checkModal, 1000);
            }
        };
        
        checkModal();
    }

    setupWhatsAppModalListeners(modal) {
        let modalClosed = false;
        
        // Função para fechar o modal e aplicar trava
        const closeModalAndLock = (source) => {
            if (!modalClosed && !this.whatsappModalClosed) {
                modalClosed = true;
                this.whatsappModalClosed = true;
                console.log(`Upsell: Modal do WhatsApp fechado via ${source}`);
                
                // Aplicar trava permanente
                this.applyWhatsAppModalLock(modal);
                
                // Parar observer
                if (observer) {
                    observer.disconnect();
                }
                
                // Remover todos os listeners
                this.removeWhatsAppModalListeners(modal);
                
                // Mostrar upsell
                setTimeout(() => {
                    this.showPostPurchaseUpsell();
                }, 500);
            }
        };
        
        // Observa mudanças no modal
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                    if (modal.style.display === 'none') {
                        closeModalAndLock('observer');
                    }
                }
            });
        });

        observer.observe(modal, { attributes: true });

        // Adiciona listener específico para o botão de fechar
        const closeButton = modal.querySelector('button[data-bs-dismiss="modal"]');
        let handleCloseClick = null;
        
        if (closeButton) {
            handleCloseClick = () => {
                closeModalAndLock('botão fechar');
            };
            
            closeButton.addEventListener('click', handleCloseClick);
        }

        // Monitora eventos Bootstrap
        const handleBootstrapClose = () => {
            closeModalAndLock('Bootstrap');
        };
        
        modal.addEventListener('hidden.bs.modal', handleBootstrapClose);
        
        // Armazenar referências para remoção posterior
        this.whatsappModalRefs = {
            modal: modal,
            observer: observer,
            closeButton: closeButton,
            handleCloseClick: handleCloseClick,
            handleBootstrapClose: handleBootstrapClose
        };
    }
    
    applyWhatsAppModalLock(modal) {
        console.log('Upsell: Aplicando trava permanente no modal do WhatsApp...');
        
        // Interceptar tentativas de abrir o modal
        const originalShow = modal.show;
        const originalModal = modal.modal;
        
        // Sobrescrever métodos de abertura
        modal.show = function() {
            console.log('Upsell: Tentativa de reabrir modal do WhatsApp bloqueada!');
            return false;
        };
        
        // Interceptar Bootstrap modal
        if (window.bootstrap && window.bootstrap.Modal) {
            const originalBootstrapShow = window.bootstrap.Modal.prototype.show;
            window.bootstrap.Modal.prototype.show = function() {
                if (this._element === modal) {
                    console.log('Upsell: Tentativa de reabrir modal do WhatsApp via Bootstrap bloqueada!');
                    return false;
                }
                return originalBootstrapShow.call(this);
            };
        }
        
        // Interceptar jQuery modal se existir
        if (window.$ && window.$.fn.modal) {
            const originalJQueryShow = window.$.fn.modal;
            window.$.fn.modal = function(options) {
                if (this[0] === modal) {
                    console.log('Upsell: Tentativa de reabrir modal do WhatsApp via jQuery bloqueada!');
                    return this;
                }
                return originalJQueryShow.call(this, options);
            };
        }
        
        // Adicionar classe CSS para identificar modal bloqueado
        modal.classList.add('upsell-blocked-modal');
        
        // Interceptar eventos de clique que podem abrir o modal
        document.addEventListener('click', (e) => {
            const target = e.target;
            if (target && (
                target.getAttribute('data-bs-target') === '#paymentModal' ||
                target.getAttribute('data-target') === '#paymentModal' ||
                target.getAttribute('onclick')?.includes('paymentModal') ||
                target.classList.contains('whatsapp-button') ||
                target.id === 'whatsappButton'
            )) {
                console.log('Upsell: Tentativa de abrir modal do WhatsApp via clique bloqueada!');
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }, true);
        
        console.log('Upsell: Trava aplicada com sucesso!');
    }
    
    removeWhatsAppModalListeners(modal) {
        if (this.whatsappModalRefs) {
            const refs = this.whatsappModalRefs;
            
            // Remover listener do botão de fechar
            if (refs.closeButton && refs.handleCloseClick) {
                refs.closeButton.removeEventListener('click', refs.handleCloseClick);
            }
            
            // Remover listener do Bootstrap
            if (refs.handleBootstrapClose) {
                modal.removeEventListener('hidden.bs.modal', refs.handleBootstrapClose);
            }
            
            // Limpar referências
            this.whatsappModalRefs = null;
        }
    }

    showPostPurchaseUpsell() {
        if (this.upsellShown) {
            console.log('Upsell: Já foi mostrado, ignorando');
            return;
        }

        console.log('Upsell: Exibindo upsell pós-compra...');
        this.upsellShown = true; // Marca como mostrado imediatamente
        setTimeout(() => {
            this.showUpsell('post_purchase');
        }, 1000);
    }

    monitorUserInactivity() {
        console.log('Upsell: Monitorando inatividade do usuário...');
        
        // Detecta quando o usuário para de interagir por um tempo
        let inactivityTimer;
        const resetInactivityTimer = () => {
            clearTimeout(inactivityTimer);
            inactivityTimer = setTimeout(() => {
                if (!this.upsellShown) {
                    console.log('Upsell: Inatividade detectada');
                    this.showUpsell('abandonment');
                }
            }, this.inactivityTimeout); // Tempo configurado do banco de dados
        };

        // Monitora atividade do usuário
        ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart'].forEach(event => {
            document.addEventListener(event, resetInactivityTimer, true);
        });

        // Inicia o timer de inatividade
        resetInactivityTimer();
    }

    monitorPageExit() {
        console.log('Upsell: Monitorando saída da página...');
        
        // Detecta tentativa de sair da página
        let exitIntentTriggered = false;
        
        // Detecta movimento do mouse para fora da janela
        document.addEventListener('mouseleave', (e) => {
            if (e.clientY <= 0 && !exitIntentTriggered && !this.upsellShown) {
                exitIntentTriggered = true;
                console.log('Upsell: Intenção de saída detectada (mouseleave)');
                this.showUpsell('abandonment');
            }
        });

        // Detecta movimento do mouse para cima (saída)
        document.addEventListener('mouseout', (e) => {
            if (e.clientY <= 0 && !exitIntentTriggered && !this.upsellShown) {
                exitIntentTriggered = true;
                console.log('Upsell: Intenção de saída detectada (mouseout)');
                this.showUpsell('abandonment');
            }
        });

        // Detecta tecla ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !this.upsellShown) {
                console.log('Upsell: Tecla ESC pressionada');
                this.showUpsell('abandonment');
            }
        });

        // Detecta tentativa de fechar a aba/janela
        window.addEventListener('beforeunload', (e) => {
            if (!this.upsellShown) {
                console.log('Upsell: Tentativa de fechar página detectada');
                this.showUpsell('abandonment');
            }
        });
    }

    async showUpsell(type) {
        console.log('Upsell: showUpsell chamado para tipo:', type);
        console.log('Upsell: upsellShown:', this.upsellShown);
        
        if (type !== 'post_purchase' && this.upsellShown) {
            console.log('Upsell: Já foi mostrado, ignorando');
            return;
        }
        
        try {
            // Extrai dados da compra atual
            await this.extractPurchaseData();
            
            console.log('Upsell: Buscando configurações para', type);
            const response = await fetch('/api/upsell-config.php');
            const config = await response.json();
            
            console.log('Upsell: Configurações recebidas:', config);
            
            if (!config.success) {
                throw new Error('Erro ao carregar configurações');
            }

            const offer = this.calculateUpsellOffer(config.config, type);
            console.log('Upsell: Oferta calculada:', offer);
            
            if (!offer) {
                console.log('Upsell: Nenhuma oferta disponível');
                return;
            }

            console.log('Upsell: Exibindo modal...');
            this.displayUpsellModal(config, type, offer);
            this.upsellShown = true;
            console.log('Upsell: Modal exibido com sucesso');

        } catch (error) {
            console.error('Erro ao exibir upsell:', error);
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

        // Extrai preço por cota (não o valor total)
        // Primeiro tenta extrair da API response
        if (this.productId) {
            try {
                const response = await fetch(`/api/get-product-by-token.php?token=${this.extractTokenFromUrl()}`);
                const data = await response.json();
                if (data.success && data.product_price) {
                    this.currentPrice = parseFloat(data.product_price);
                    console.log('Upsell: Preço por cota extraído da API:', this.currentPrice);
                }
            } catch (error) {
                console.log('Upsell: Erro ao extrair preço da API:', error);
            }
        }
        
        // Fallback: extrai do valor total dividido pela quantidade
        if (!this.currentPrice || this.currentPrice === 0) {
            const valueElements = document.querySelectorAll('.result');
            valueElements.forEach(element => {
                if (element.textContent.includes('R$')) {
                    const valueText = element.textContent;
                    const totalValue = parseFloat(valueText.replace('R$', '').replace(',', '.')) || 0;
                    if (totalValue > 0 && this.currentQuantity > 0) {
                        this.currentPrice = totalValue / this.currentQuantity;
                        console.log('Upsell: Preço por cota calculado:', this.currentPrice, '(total:', totalValue, '/ quantidade:', this.currentQuantity, ')');
                    }
                }
            });
        }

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

    extractTokenFromUrl() {
        const pathname = window.location.pathname;
        const match = pathname.match(/\/compra\/([^\/]+)/);
        return match ? match[1] : null;
    }

    calculateUpsellOffer(config, type) {
        console.log('Upsell: Calculando oferta para tipo:', type);
        console.log('Upsell: currentQuantity:', this.currentQuantity);
        console.log('Upsell: currentPrice:', this.currentPrice);
        
        const rules = type === 'abandonment' ? config.abandonment_rules : config.post_purchase_rules;
        console.log('Upsell: Regras encontradas para', type, ':', rules);
        
        if (!rules || rules.length === 0) {
            console.log('Upsell: Nenhuma regra encontrada para', type);
            return null;
        }

        let bestOffer = null;
        let maxDiscount = 0;

        rules.forEach(rule => {
            console.log('Upsell: Verificando regra:', rule);
            console.log('Upsell: currentQuantity >= rule.min_quantity?', this.currentQuantity >= rule.min_quantity);
            console.log('Upsell: rule.discount_percent > maxDiscount?', rule.discount_percent > maxDiscount);
            
            if (this.currentQuantity >= rule.min_quantity && rule.discount_percent > maxDiscount) {
                // Calcular preço com desconto
                let discountedPrice = this.currentPrice * (1 - rule.discount_percent / 100);
                let totalNewPrice = discountedPrice * rule.additional_quantity;
                
                // Aplicar regra de valor mínimo de R$ 7,00
                const minValue = 7.00;
                console.log('Upsell: Verificando valor mínimo...');
                console.log('Upsell: Valor total calculado:', totalNewPrice);
                console.log('Upsell: Valor mínimo:', minValue);
                
                // Sempre usar a quantidade da regra, sem ajustes complexos
                bestOffer = {
                    additionalQuantity: rule.additional_quantity,
                    discountPercent: rule.discount_percent,
                    discountedPrice: discountedPrice,
                    totalNewPrice: totalNewPrice,
                    originalQuantity: rule.additional_quantity,
                    adjusted: false
                };
                
                // Se o valor for menor que R$ 7,00, apenas marcar como ajustado para mostrar aviso
                if (totalNewPrice < minValue) {
                    console.log('Upsell: Valor total menor que R$ 7,00:', totalNewPrice);
                    bestOffer.adjusted = true;
                    bestOffer.minValueWarning = true;
                }
                
                maxDiscount = rule.discount_percent;
                console.log('Upsell: Nova melhor oferta:', bestOffer);
            }
        });

        console.log('Upsell: Melhor oferta final:', bestOffer);
        return bestOffer;
    }

    displayUpsellModal(config, type, offer) {
        // Remove modal existente se houver
        const existingModal = document.querySelector('.upsell-modal');
        if (existingModal) {
            existingModal.remove();
        }

        const title = type === 'abandonment' ? '🎯 Não vá embora ainda!' : '🎉 Oferta Especial!';
        
        // Criar texto mais detalhado e bonito
        let subtitle = '';
        if (type === 'abandonment') {
            subtitle = `Você tem <strong>${this.currentQuantity} cotas</strong> no seu carrinho.<br><br>`;
        } else {
            subtitle = `Você comprou <strong>${this.currentQuantity} cotas</strong> com sucesso!<br><br>`;
        }
        
        // Adicionar informações sobre a oferta
        if (offer.adjusted) {
            subtitle += `🔥 <strong>OFERTA ESPECIAL AJUSTADA:</strong><br>`;
            subtitle += `Garanta mais <strong>${offer.additionalQuantity} cotas</strong> com <strong>${offer.discountPercent}% de desconto</strong>!<br><br>`;
            subtitle += `💰 <strong>Valor por cota:</strong> R$ ${offer.discountedPrice.toFixed(2).replace('.', ',')}<br>`;
            subtitle += `📊 <strong>Valor total:</strong> R$ ${offer.totalNewPrice.toFixed(2).replace('.', ',')}<br>`;
        } else {
            subtitle += `🔥 <strong>OFERTA ESPECIAL:</strong><br>`;
            subtitle += `Garanta mais <strong>${offer.additionalQuantity} cotas</strong> com <strong>${offer.discountPercent}% de desconto</strong>!<br><br>`;
            subtitle += `💰 <strong>Valor por cota:</strong> R$ ${offer.discountedPrice.toFixed(2).replace('.', ',')}<br>`;
            subtitle += `📊 <strong>Valor total:</strong> R$ ${offer.totalNewPrice.toFixed(2).replace('.', ',')}`;
        }

        const modal = document.createElement('div');
        modal.className = 'upsell-modal';
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10000;
        `;

        modal.innerHTML = `
            <div style="background: white; border-radius: 12px; max-width: 500px; width: 90%; max-height: 80vh; overflow-y: auto; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);">
                <div style="padding: 30px; text-align: center;">
                    <h2 style="color: #7c3aed; margin-bottom: 15px;">${title}</h2>
                    <div style="background: linear-gradient(135deg, #fffbe6 0%, #fef3c7 100%); border: 2px solid #f59e0b; border-radius: 12px; padding: 25px; margin-bottom: 25px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                        <div style="color: #1f2937; font-size: 1.1em; line-height: 1.6;">
                            ${subtitle}
                        </div>
                    </div>
                    
                    <!-- Seletor de Quantidade -->
                    <div style="margin: 20px 0; display: flex; align-items: center; justify-content: center; gap: 15px;">
                        <div style="display: flex; align-items: center; background: #f3f4f6; border-radius: 8px; padding: 5px;">
                            <button id="decreaseQty" style="width: 40px; height: 40px; border: none; background: #374151; color: white; border-radius: 50%; cursor: pointer; font-size: 18px; display: flex; align-items: center; justify-content: center;">-</button>
                            <input type="number" id="upsellQuantity" value="${offer ? offer.additionalQuantity : 50}" min="1" max="1000" 
                                   style="width: 80px; height: 40px; text-align: center; border: none; background: white; border-radius: 4px; font-size: 16px; font-weight: bold; margin: 0 10px;">
                            <button id="increaseQty" style="width: 40px; height: 40px; border: none; background: #374151; color: white; border-radius: 50%; cursor: pointer; font-size: 18px; display: flex; align-items: center; justify-content: center;">+</button>
                        </div>
                    </div>
                    
                    <!-- Informações de Preço -->
                    <div style="background: #f0f9ff; border: 2px solid #0ea5e9; border-radius: 10px; padding: 20px; margin: 20px 0;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <span style="color: #1e40af; font-weight: bold;">Valor por cota:</span>
                            <span id="pricePerShare" style="color: #059669; font-weight: bold; font-size: 1.2em;">R$ ${offer ? offer.discountedPrice.toFixed(2).replace('.', ',') : '0,00'}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #1e40af; font-weight: bold;">Total:</span>
                            <span id="totalPrice" style="color: #059669; font-weight: bold; font-size: 1.4em;">R$ ${offer ? offer.totalNewPrice.toFixed(2).replace('.', ',') : '0,00'}</span>
                        </div>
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

        document.body.appendChild(modal);

        // Configura seletor de quantidade
        this.setupQuantitySelector(modal, offer);
    }

    setupQuantitySelector(modal, offer) {
        const quantityInput = modal.querySelector('#upsellQuantity');
        const decreaseBtn = modal.querySelector('#decreaseQty');
        const increaseBtn = modal.querySelector('#increaseQty');
        const totalPriceDiv = modal.querySelector('#totalPrice');
        const pricePerShareDiv = modal.querySelector('#pricePerShare');

        console.log('Upsell: Preço por cota:', offer.discountedPrice);

        const updateTotalPrice = () => {
            const quantity = parseInt(quantityInput.value) || 1;
            const newTotal = offer.discountedPrice * quantity;
            
            // Atualizar preço por cota e total
            pricePerShareDiv.textContent = `R$ ${offer.discountedPrice.toFixed(2).replace('.', ',')}`;
            totalPriceDiv.textContent = `R$ ${newTotal.toFixed(2).replace('.', ',')}`;
            totalPriceDiv.style.color = '#059669';
        };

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

        quantityInput.addEventListener('input', () => {
            updateTotalPrice();
        });

        // Configura botão de continuar
        modal.querySelector('#continueUpsellBtn').addEventListener('click', () => {
            const selectedQuantity = parseInt(quantityInput.value) || 1;
            const finalTotal = offer.discountedPrice * selectedQuantity;
            
            console.log('=== BOTÃO PARTICIPAR CLICADO ===');
            console.log('Quantidade no input:', quantityInput.value);
            console.log('Quantidade selecionada:', selectedQuantity);
            console.log('Preço por cota:', offer.discountedPrice);
            console.log('Total calculado:', finalTotal);
            console.log('Quantidade original da regra:', offer.additionalQuantity);
            
            const updatedOffer = {
                ...offer,
                additionalQuantity: selectedQuantity,
                totalNewPrice: finalTotal
            };
            
            console.log('Offer atualizado:', updatedOffer);
            this.processUpsellOrder(updatedOffer, 'post_purchase');
        });
        
        // Inicializar com valores corretos
        updateTotalPrice();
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

            const continueBtn = document.getElementById('continueUpsellBtn');
            if (continueBtn) {
                continueBtn.innerHTML = '⏳ Processando...';
                continueBtn.disabled = true;
            }

            // Primeiro adicionar ao carrinho (igual ao automatic.php)
            console.log('=== ADICIONANDO AO CARRINHO ===');
            console.log('Product ID:', this.productId);
            console.log('Quantidade selecionada pelo usuário:', offer.additionalQuantity);
            console.log('Total do pedido:', offer.totalNewPrice);
            
            const addToCartData = new FormData();
            addToCartData.append('product_id', this.productId);
            addToCartData.append('qty', offer.additionalQuantity);
            // Temporariamente removido upsell_price para evitar erro 500
            // addToCartData.append('upsell_price', offer.discountedPrice);
            
            console.log('Dados enviados para add_to_card:');
            console.log('- product_id:', this.productId);
            console.log('- qty:', offer.additionalQuantity);
            console.log('- upsell_price: REMOVIDO TEMPORARIAMENTE');

            const addToCartResponse = await fetch('/class/Main.php?action=add_to_card', {
                method: 'POST',
                body: addToCartData
            });

            if (!addToCartResponse.ok) {
                throw new Error('Erro ao adicionar ao carrinho');
            }

            const addToCartResult = await addToCartResponse.json();
            console.log('=== RESULTADO ADICIONAR AO CARRINHO ===');
            console.log('Resultado:', addToCartResult);

            if (addToCartResult.status !== 'success') {
                throw new Error(addToCartResult.msg || 'Erro ao adicionar ao carrinho');
            }

            // Agora criar o pedido (igual ao automatic.php)
            console.log('=== CRIANDO PEDIDO ===');
            const formData = new FormData();
            formData.append('product_id', this.productId);
            formData.append('ref', ''); // Referência vazia para upsell
            formData.append('numbers', ''); // Números serão gerados automaticamente
            formData.append('upsell_discount', offer.discountPercent); // Enviar desconto do upsell

            console.log('=== DADOS ENVIADOS PARA API ===');
            console.log('product_id:', this.productId);
            console.log('ref:', '');
            console.log('numbers:', '');
            console.log('Upsell - additionalQuantity:', offer.additionalQuantity);
            console.log('Upsell - discountPercent:', offer.discountPercent);
            console.log('Upsell - original_quantity:', this.currentQuantity);
            console.log('Upsell - type:', type);
            console.log('Upsell - discount sent:', offer.discountPercent);

            // Usar a função existente do sistema (igual ao automatic.php)
            const response = await fetch('/class/Main.php?action=place_order_process', {
                method: 'POST',
                body: formData
            });

            console.log('=== RESPOSTA RECEBIDA ===');
            console.log('Status:', response.status);
            console.log('Status Text:', response.statusText);
            console.log('OK:', response.ok);

            if (!response.ok) {
                const errorText = await response.text();
                console.error('Conteúdo da resposta de erro:', errorText);
                
                // Tenta decodificar JSON do erro
                let errorData = null;
                try {
                    errorData = JSON.parse(errorText);
                } catch (e) {
                    console.log('Erro não é JSON válido');
                }
                
                // Monta mensagem de erro detalhada
                let errorMessage = `Erro HTTP: ${response.status} - ${response.statusText}`;
                if (errorData && errorData.debug) {
                    errorMessage += `\n\nDetalhes do erro:\n`;
                    if (errorData.debug.error) errorMessage += `Erro: ${errorData.debug.error}\n`;
                    if (errorData.debug.file) errorMessage += `Arquivo: ${errorData.debug.file}\n`;
                    if (errorData.debug.line) errorMessage += `Linha: ${errorData.debug.line}\n`;
                    if (errorData.debug.output) errorMessage += `Output: ${errorData.debug.output}`;
                } else {
                    errorMessage += `\n\nResposta completa:\n${errorText}`;
                }
                
                throw new Error(errorMessage);
            }

            const responseText = await response.text();
            console.log('=== CONTEÚDO DA RESPOSTA ===');
            console.log('Resposta completa:', responseText);
            console.log('Tamanho da resposta:', responseText.length);
            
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

            // Seguir o padrão do automatic.php
            if (result.status === 'success') {
                console.log('=== PEDIDO CRIADO COM SUCESSO ===');
                console.log('Order ID:', result.order_id);
                console.log('Order Token:', result.order_token);
                console.log('Redirect:', result.redirect);
                console.log('Resultado completo:', result);
                
                // Log temporário para debug
                console.log("=== DEBUG ORDER CREATION ===");
                console.log("Result completo:", result);
                console.log("Order ID do result:", result.order_id);
                
                // Salvar dados do upsell na tabela upsell_history
                await this.saveUpsellHistory(offer, type, result.order_id);
                
                if (continueBtn) {
                    continueBtn.innerHTML = '✅ Pedido Criado!';
                    continueBtn.style.background = '#10b981';
                }
                
                // Redirecionar para a página de pagamento (igual ao automatic.php)
                setTimeout(() => {
                    console.log('=== REDIRECIONANDO ===');
                    console.log('URL de destino:', result.redirect);
                    location.replace(result.redirect);
                }, 2000);
                
            } else if (result.status === 'pay2m') {
                console.log('=== REDIRECIONAMENTO PAY2M ===');
                console.log('Erro:', result.error);
                console.log('Redirect:', result.redirect);
                
                alert(result.error);
                location.replace(result.redirect);
            } else {
                console.error('=== ERRO NO PEDIDO ===');
                console.error('Status:', result.status);
                console.error('Erro:', result.error);
                if (result.debug) {
                    console.error('Debug:', result.debug);
                }
                
                alert(result.error || 'Erro desconhecido');
                location.reload();
            }

        } catch (error) {
            console.error('=== ERRO GERAL ===');
            console.error('Tipo do erro:', error.constructor.name);
            console.error('Mensagem:', error.message);
            console.error('Stack trace:', error.stack);
            
            const continueBtn = document.getElementById('continueUpsellBtn');
            if (continueBtn) {
                continueBtn.innerHTML = 'Continuar →';
                continueBtn.disabled = false;
            }
            
            alert('Erro ao criar pedido: ' + error.message);
        }
    }

    async saveUpsellHistory(offer, type, orderId) {
        try {
            // Preparar dados para salvar na tabela upsell_history
            const upsellData = {
                customer_id: await this.getCurrentCustomerId(),
                product_id: parseInt(this.productId),
                original_quantity: this.currentQuantity,
                upsell_quantity: offer.additionalQuantity,
                discount_percent: offer.discountPercent,
                original_price: this.currentPrice,
                discounted_price: offer.discountedPrice,
                total_amount: offer.totalNewPrice,
                cpf: await this.getCurrentCustomerCpf(),
                upsell_type: type,
                status: 'pending',
                order_id: orderId
            };
            
            // Log temporário para debug
            console.log("=== DEBUG UPSELL SAVE ===");
            console.log("Order ID recebido:", orderId);
            console.log("Dados enviados:", upsellData);
            
            // Enviar dados para API de salvamento
            const response = await fetch('/api/upsell-save-history.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(upsellData)
            });
            
            if (!response.ok) {
                throw new Error(`Erro HTTP: ${response.status} - ${response.statusText}`);
            }
            
            const result = await response.json();
            
            if (result.success) {
                // Histórico salvo com sucesso
            } else {
                // Erro ao salvar histórico, mas não interrompe o fluxo
            }
            
        } catch (error) {
            // Erro ao salvar histórico, mas não interrompe o fluxo principal
        }
    }
    
    async getCurrentCustomerId() {
        try {
            // Tentar extrair customer_id da sessão ou localStorage
            const customerId = localStorage.getItem('customer_id') || 
                              sessionStorage.getItem('customer_id') ||
                              this.extractCustomerIdFromPage();
            
            if (customerId && customerId !== '0') {
                return parseInt(customerId);
            }
            
            // Fallback: buscar via API
            const response = await fetch('/api/get-current-customer.php');
            const result = await response.json();
            
            if (result.success && result.customer_id) {
                return parseInt(result.customer_id);
            }
            
            return 1; // ID padrão
            
        } catch (error) {
            return 1; // ID padrão
        }
    }
    
    async getCurrentCustomerCpf() {
        try {
            // Tentar extrair CPF da sessão ou localStorage
            const cpf = localStorage.getItem('customer_cpf') || 
                        sessionStorage.getItem('customer_cpf') ||
                        this.extractCpfFromPage();
            
            if (cpf) {
                return cpf;
            }
            
            // Fallback: buscar via API
            const response = await fetch('/api/get-current-customer.php');
            const result = await response.json();
            
            if (result.success && result.cpf) {
                return result.cpf;
            }
            
            return null;
            
        } catch (error) {
            return null;
        }
    }
    
    extractCustomerIdFromPage() {
        // Tentar extrair customer_id de elementos da página
        const customerIdElement = document.querySelector('[data-customer-id]');
        if (customerIdElement) {
            return customerIdElement.getAttribute('data-customer-id');
        }
        
        // Tentar extrair de inputs hidden
        const customerIdInput = document.querySelector('input[name="customer_id"]');
        if (customerIdInput) {
            return customerIdInput.value;
        }
        
        return null;
    }
    
    extractCpfFromPage() {
        // Tentar extrair CPF de elementos da página
        const cpfElement = document.querySelector('[data-cpf]');
        if (cpfElement) {
            return cpfElement.getAttribute('data-cpf');
        }
        
        // Tentar extrair de inputs
        const cpfInput = document.querySelector('input[name="cpf"]');
        if (cpfInput) {
            return cpfInput.value;
        }
        
        return null;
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
            const productId = await this.getProductIdByOrderToken(pathMatch[1]);
            if (productId && productId !== '0') {
                return productId;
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
}

// Inicializa o sistema quando a página carrega
document.addEventListener('DOMContentLoaded', () => {
    new FixedUpsellSystem();
});
