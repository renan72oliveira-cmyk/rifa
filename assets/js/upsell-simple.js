/**
 * Sistema de Upsell Pós-Compra
 * Aparece após o modal do WhatsApp ser fechado
 */

class PostPurchaseUpsell {
    constructor() {
        this.isPurchasePage = window.location.pathname.includes('/compra/');
        this.upsellShown = false;
        this.currentQuantity = 0;
        this.currentPrice = 0;
        this.productName = '';
        this.init();
    }

    init() {
        if (!this.isPurchasePage) {
            console.log('Upsell: Não é uma página de compra');
            return;
        }
        
        console.log('Upsell: Página de compra detectada, aguardando modal do WhatsApp...');
        
        // Monitora quando o modal do WhatsApp é fechado
        this.monitorWhatsAppModal();
    }

    monitorWhatsAppModal() {
        // Monitora o modal do WhatsApp
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                    const modal = document.getElementById('paymentModal');
                    if (modal && modal.style.display === 'none') {
                        console.log('Upsell: Modal do WhatsApp fechado, exibindo upsell...');
                        setTimeout(() => {
                            this.showUpsell();
                        }, 1000); // Aguarda 1 segundo após fechar
                    }
                }
            });
        });

        // Observa mudanças no modal
        const modal = document.getElementById('paymentModal');
        if (modal) {
            observer.observe(modal, { attributes: true });
        }

        // Também monitora cliques no botão de fechar
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-close') || 
                e.target.classList.contains('btn-primary') ||
                e.target.textContent.includes('Fechar')) {
                setTimeout(() => {
                    this.showUpsell();
                }, 1000);
            }
        });
    }

    async showUpsell() {
        if (this.upsellShown) {
            console.log('Upsell: Já foi mostrado');
            return;
        }
        
        try {
            // Extrai dados da compra atual
            this.extractPurchaseData();
            
            console.log('Upsell: Buscando configurações...');
            const response = await fetch('/api/upsell-config.php');
            const config = await response.json();
            
            console.log('Upsell: Resposta da API:', config);
            
            if (config.success) {
                console.log('Upsell: Configurações carregadas:', config.config);
                this.upsellShown = true;
                this.displayUpsellModal(config.config);
            } else {
                console.log('Upsell: Erro ao carregar configurações:', config.message);
                // Mostra modal com configurações padrão em caso de erro
                this.displayUpsellModal({
                    abandonment_rules: [
                        {min_qty: 50, discount: 20},
                        {min_qty: 100, discount: 30},
                        {min_qty: 200, discount: 40}
                    ]
                });
            }
        } catch (error) {
            console.log('Upsell: Erro ao buscar configurações:', error);
            // Mostra modal com configurações padrão em caso de erro
            this.displayUpsellModal({
                abandonment_rules: [
                    {min_qty: 50, discount: 20},
                    {min_qty: 100, discount: 30},
                    {min_qty: 200, discount: 40}
                ]
            });
        }
    }

    extractPurchaseData() {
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
        this.productId = this.extractProductIdFromPage();

        console.log('Dados extraídos:', {
            quantity: this.currentQuantity,
            price: this.currentPrice,
            product: this.productName,
            productId: this.productId
        });
    }

    calculateUpsellOffer(config) {
        const rules = config.abandonment_rules || [];
        let bestOffer = null;
        let maxDiscount = 0;

        // Encontra a melhor oferta baseada na quantidade atual
        rules.forEach(rule => {
            if (this.currentQuantity >= rule.min_qty && rule.discount > maxDiscount) {
                maxDiscount = rule.discount;
                bestOffer = rule;
            }
        });

        if (bestOffer) {
            const additionalQuantity = Math.max(50, this.currentQuantity); // Mínimo 50 cotas extras
            const discountPercent = bestOffer.discount;
            const originalPrice = this.currentPrice / this.currentQuantity; // Preço por cota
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

    displayUpsellModal(config) {
        const offer = this.calculateUpsellOffer(config);
        
        if (!offer) {
            console.log('Upsell: Nenhuma oferta disponível');
            return;
        }

        const modal = document.createElement('div');
        modal.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10000;
            font-family: sans-serif;
        `;

        const modalContent = document.createElement('div');
        modalContent.style.cssText = `
            background-color: #fff;
            padding: 0;
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            position: relative;
            animation: fadeIn 0.3s ease-out;
            overflow: hidden;
        `;

        // Header
        const header = document.createElement('div');
        header.style.cssText = `
            background-color: #fff;
            padding: 20px;
            border-bottom: 1px solid #eee;
            text-align: center;
        `;

        const title = document.createElement('h3');
        title.textContent = 'Criar reserva';
        title.style.cssText = `
            margin: 0;
            color: #333;
            font-size: 20px;
            font-weight: bold;
        `;

        const closeBtn = document.createElement('button');
        closeBtn.innerHTML = '×';
        closeBtn.style.cssText = `
            position: absolute;
            top: 15px;
            right: 20px;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
        `;

        header.appendChild(title);
        header.appendChild(closeBtn);

        // Seção de Upsell (amarela)
        const upsellSection = document.createElement('div');
        upsellSection.style.cssText = `
            background-color: #fff3cd;
            padding: 20px;
            text-align: center;
        `;

        const upsellTitle = document.createElement('div');
        upsellTitle.innerHTML = `
            <div style="font-size: 18px; font-weight: bold; color: #333; margin-bottom: 10px;">
                Adicione +${offer.additionalQuantity} títulos por R$ ${offer.discountedPrice.toFixed(2).replace('.', ',')} 🏆
            </div>
            <div style="font-size: 14px; color: #666; margin-bottom: 15px;">
                Seu título da sorte pode estar aqui! Não perca essa chance 🚀
            </div>
        `;

        const upsellButton = document.createElement('button');
        upsellButton.textContent = 'Eu Quero Agora!';
        upsellButton.style.cssText = `
            background-color: #17a2b8;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
        `;

        upsellSection.appendChild(upsellTitle);
        upsellSection.appendChild(upsellButton);

        // Seção de detalhes da compra
        const detailsSection = document.createElement('div');
        detailsSection.style.cssText = `
            background-color: #fff;
            padding: 20px;
            border-bottom: 1px solid #eee;
        `;

        const detailsText = document.createElement('div');
        detailsText.innerHTML = `
            <div style="font-size: 14px; color: #333;">
                Você está adquirindo ${this.currentQuantity} títulos por R$ ${this.currentPrice.toFixed(2).replace('.', ',')} da ação ${this.productName}
            </div>
        `;

        detailsSection.appendChild(detailsText);

        // Seção do CPF
        const cpfSection = document.createElement('div');
        cpfSection.style.cssText = `
            background-color: #fff;
            padding: 20px;
        `;

        const cpfLabel = document.createElement('label');
        cpfLabel.textContent = 'Informe o CPF';
        cpfLabel.style.cssText = `
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #333;
        `;

        const cpfInput = document.createElement('input');
        cpfInput.type = 'text';
        cpfInput.placeholder = 'CPF';
        cpfInput.style.cssText = `
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
            margin-bottom: 10px;
            box-sizing: border-box;
        `;

        const cpfInfo = document.createElement('div');
        cpfInfo.style.cssText = `
            background-color: #fff3cd;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 12px;
            color: #856404;
            display: flex;
            align-items: center;
        `;
        cpfInfo.innerHTML = '<span style="margin-right: 8px;">ℹ</span> Informe seu CPF para continuar.';

        cpfSection.appendChild(cpfLabel);
        cpfSection.appendChild(cpfInput);
        cpfSection.appendChild(cpfInfo);

        // Botão principal
        const mainButton = document.createElement('button');
        mainButton.textContent = 'Continuar →';
        mainButton.style.cssText = `
            background-color: #007bff;
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
        `;

        // Montar modal
        modalContent.appendChild(header);
        modalContent.appendChild(upsellSection);
        modalContent.appendChild(detailsSection);
        modalContent.appendChild(cpfSection);
        modalContent.appendChild(mainButton);
        modal.appendChild(modalContent);
        document.body.appendChild(modal);

        // Eventos
        closeBtn.onclick = () => modal.remove();
        
        upsellButton.onclick = () => {
            this.processUpsellOrder(offer);
            modal.remove();
        };

        mainButton.onclick = () => {
            const cpf = cpfInput.value.trim();
            if (!cpf) {
                alert('Por favor, informe seu CPF para continuar.');
                return;
            }
            this.processUpsellOrder(offer, cpf);
            modal.remove();
        };

        // Auto-close after 30 seconds
        setTimeout(() => {
            if (document.body.contains(modal)) {
                modal.remove();
                console.log('Upsell: Modal fechado automaticamente.');
            }
        }, 30000);
    }

    async processUpsellOrder(offer, cpf = '') {
        console.log('Processando upsell:', offer);
        
        try {
            if (!this.productId) {
                throw new Error('ID do produto não encontrado');
            }

            // Envia dados para a API
            const formData = new FormData();
            formData.append('product_id', this.productId);
            formData.append('quantity', offer.additionalQuantity);
            formData.append('discount', offer.discountPercent);
            formData.append('cpf', cpf);
            formData.append('original_quantity', this.currentQuantity);

            const response = await fetch('/api/upsell-process.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.success) {
                console.log('Upsell processado com sucesso:', result.data);
                
                // Redireciona para o checkout normal do sistema
                window.location.href = '/checkout';
            } else {
                throw new Error(result.message || 'Erro ao processar upsell');
            }

        } catch (error) {
            console.error('Erro ao processar upsell:', error);
            alert('Erro ao processar upsell: ' + error.message);
        }
    }

    extractProductIdFromPage() {
        // Tenta extrair o product_id da página atual
        // Baseado na estrutura da página de compra
        
        // Primeiro, tenta extrair da URL atual
        const urlParams = new URLSearchParams(window.location.search);
        const productIdFromUrl = urlParams.get('id');
        if (productIdFromUrl) {
            return productIdFromUrl;
        }

        // Se não encontrou na URL, tenta extrair do link do produto
        const productLink = document.querySelector('.SorteioTpl_title__3RLtu a');
        if (productLink) {
            const href = productLink.getAttribute('href');
            const match = href.match(/\/campanha\/(.+)/);
            if (match) {
                // Faz uma consulta AJAX para obter o ID do produto pelo slug
                return this.getProductIdBySlug(match[1]);
            }
        }

        // Se não encontrou, usa um valor padrão (você pode ajustar conforme necessário)
        return '1';
    }

    async getProductIdBySlug(slug) {
        try {
            const response = await fetch(`/api/get-product-id.php?slug=${encodeURIComponent(slug)}`);
            const result = await response.json();
            return result.success ? result.product_id : '1';
        } catch (error) {
            console.log('Erro ao obter ID do produto:', error);
            return '1';
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    new PostPurchaseUpsell();
});