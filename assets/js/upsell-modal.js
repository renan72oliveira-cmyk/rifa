/**
 * Sistema de Upsell Modal
 * Exibe upsells de forma elegante no frontend
 */

class UpsellModal {
    constructor() {
        this.modal = null;
        this.currentUpsell = null;
        this.isVisible = false;
        this.init();
    }

    init() {
        this.createModal();
        this.bindEvents();
    }

    createModal() {
        // Criar estrutura do modal
        const modalHTML = `
            <div id="upsell-modal" class="upsell-modal-overlay" style="display: none;">
                <div class="upsell-modal-container">
                    <div class="upsell-modal-header">
                        <button class="upsell-close-btn" onclick="upsellModal.close()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="upsell-modal-body">
                        <div class="upsell-content">
                            <div class="upsell-image-container">
                                <img id="upsell-product-image" src="" alt="Produto" class="upsell-product-image">
                            </div>
                            <div class="upsell-info">
                                <h2 id="upsell-title" class="upsell-title"></h2>
                                <p id="upsell-description" class="upsell-description"></p>
                                
                                <div class="upsell-pricing">
                                    <div class="price-comparison">
                                        <span id="upsell-original-price" class="original-price"></span>
                                        <span id="upsell-discount-badge" class="discount-badge"></span>
                                    </div>
                                    <div id="upsell-final-price" class="final-price"></div>
                                    <div id="upsell-savings" class="savings-text"></div>
                                </div>
                                
                                <div class="upsell-urgency">
                                    <i class="fas fa-clock"></i>
                                    <span id="upsell-timer" class="timer-text"></span>
                                </div>
                                
                                <div class="upsell-actions">
                                    <button id="upsell-accept-btn" class="upsell-accept-btn">
                                        <i class="fas fa-shopping-cart"></i>
                                        <span id="upsell-button-text"></span>
                                    </button>
                                    <button id="upsell-decline-btn" class="upsell-decline-btn">
                                        Não, obrigado
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        // Adicionar ao body
        document.body.insertAdjacentHTML('beforeend', modalHTML);
        this.modal = document.getElementById('upsell-modal');
    }

    bindEvents() {
        // Botão de aceitar
        document.getElementById('upsell-accept-btn').addEventListener('click', () => {
            this.acceptUpsell();
        });

        // Botão de recusar
        document.getElementById('upsell-decline-btn').addEventListener('click', () => {
            this.declineUpsell();
        });

        // Fechar ao clicar fora
        this.modal.addEventListener('click', (e) => {
            if (e.target === this.modal) {
                this.close();
            }
        });

        // Fechar com ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isVisible) {
                this.close();
            }
        });
    }

    show(upsellData) {
        if (!upsellData) return;

        this.currentUpsell = upsellData;
        this.populateModal(upsellData);
        this.modal.style.display = 'flex';
        this.isVisible = true;

        // Animar entrada
        setTimeout(() => {
            this.modal.classList.add('show');
        }, 10);

        // Iniciar countdown
        this.startCountdown(upsellData.expiry_hours);

        // Registrar visualização
        this.trackUpsellView(upsellData);
    }

    populateModal(data) {
        document.getElementById('upsell-title').textContent = data.title;
        document.getElementById('upsell-description').textContent = data.description;
        document.getElementById('upsell-product-image').src = data.product_image;
        document.getElementById('upsell-button-text').textContent = data.button_text;
        
        // Preços
        document.getElementById('upsell-original-price').textContent = `De: R$ ${this.formatPrice(data.original_price)}`;
        document.getElementById('upsell-final-price').textContent = `Por: R$ ${this.formatPrice(data.final_price)}`;
        document.getElementById('upsell-discount-badge').textContent = `${data.discount_percentage}% OFF`;
        document.getElementById('upsell-savings').textContent = `Você economiza R$ ${this.formatPrice(data.original_price - data.final_price)}!`;
    }

    startCountdown(hours) {
        const timerElement = document.getElementById('upsell-timer');
        const expiryTime = new Date().getTime() + (hours * 60 * 60 * 1000);

        const timer = setInterval(() => {
            const now = new Date().getTime();
            const distance = expiryTime - now;

            if (distance < 0) {
                clearInterval(timer);
                timerElement.textContent = "EXPIRADO!";
                this.close();
                return;
            }

            const hoursLeft = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutesLeft = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const secondsLeft = Math.floor((distance % (1000 * 60)) / 1000);

            timerElement.textContent = `${hoursLeft}h ${minutesLeft}m ${secondsLeft}s`;
        }, 1000);
    }

    acceptUpsell() {
        if (!this.currentUpsell) return;

        // Redirecionar para página de upsell
        window.location.href = `${this.currentUpsell.redirect_url}`;
    }

    declineUpsell() {
        this.close();
        
        // Registrar recusa
        if (this.currentUpsell) {
            this.trackUpsellDecline(this.currentUpsell);
        }
    }

    close() {
        this.modal.classList.remove('show');
        setTimeout(() => {
            this.modal.style.display = 'none';
            this.isVisible = false;
            this.currentUpsell = null;
        }, 300);
    }

    formatPrice(price) {
        return new Intl.NumberFormat('pt-BR', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(price);
    }

    trackUpsellView(data) {
        // Enviar evento de visualização
        fetch(`${BASE_URL}api/upsell_track.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'view',
                upsell_id: data.upsell_id,
                customer_id: data.customer_id,
                product_id: data.product_id
            })
        }).catch(error => {
            console.error('Erro ao rastrear visualização:', error);
        });
    }

    trackUpsellDecline(data) {
        // Enviar evento de recusa
        fetch(`${BASE_URL}api/upsell_track.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'decline',
                upsell_id: data.upsell_id,
                customer_id: data.customer_id,
                product_id: data.product_id
            })
        }).catch(error => {
            console.error('Erro ao rastrear recusa:', error);
        });
    }
}

// CSS para o modal
const upsellModalCSS = `
<style>
.upsell-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.8);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.upsell-modal-overlay.show {
    opacity: 1;
}

.upsell-modal-container {
    background: white;
    border-radius: 15px;
    max-width: 600px;
    width: 90%;
    max-height: 90vh;
    overflow-y: auto;
    position: relative;
    transform: scale(0.8);
    transition: transform 0.3s ease;
}

.upsell-modal-overlay.show .upsell-modal-container {
    transform: scale(1);
}

.upsell-modal-header {
    position: absolute;
    top: 15px;
    right: 15px;
    z-index: 10;
}

.upsell-close-btn {
    background: rgba(0, 0, 0, 0.5);
    border: none;
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.3s ease;
}

.upsell-close-btn:hover {
    background: rgba(0, 0, 0, 0.8);
}

.upsell-modal-body {
    padding: 0;
}

.upsell-content {
    display: flex;
    flex-direction: column;
}

.upsell-image-container {
    position: relative;
    height: 200px;
    overflow: hidden;
    border-radius: 15px 15px 0 0;
}

.upsell-product-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.upsell-info {
    padding: 30px;
}

.upsell-title {
    font-size: 24px;
    font-weight: bold;
    color: #333;
    margin-bottom: 15px;
}

.upsell-description {
    color: #666;
    margin-bottom: 20px;
    line-height: 1.6;
}

.upsell-pricing {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.price-comparison {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}

.original-price {
    text-decoration: line-through;
    color: #6c757d;
    font-size: 16px;
}

.discount-badge {
    background: #dc3545;
    color: white;
    padding: 5px 15px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: bold;
}

.final-price {
    font-size: 28px;
    font-weight: bold;
    color: #28a745;
    text-align: center;
}

.savings-text {
    text-align: center;
    color: #28a745;
    font-weight: bold;
    margin-top: 10px;
}

.upsell-urgency {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    padding: 15px;
    border-radius: 10px;
    text-align: center;
    margin-bottom: 20px;
}

.timer-text {
    font-weight: bold;
    color: #856404;
}

.upsell-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.upsell-accept-btn {
    background: linear-gradient(45deg, #28a745, #20c997);
    border: none;
    color: white;
    padding: 15px 30px;
    border-radius: 50px;
    font-size: 18px;
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
}

.upsell-accept-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(40, 167, 69, 0.3);
}

.upsell-decline-btn {
    background: transparent;
    border: 1px solid #6c757d;
    color: #6c757d;
    padding: 10px 20px;
    border-radius: 25px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.upsell-decline-btn:hover {
    background: #6c757d;
    color: white;
}

@media (max-width: 768px) {
    .upsell-modal-container {
        width: 95%;
        margin: 20px;
    }
    
    .upsell-info {
        padding: 20px;
    }
    
    .upsell-title {
        font-size: 20px;
    }
    
    .final-price {
        font-size: 24px;
    }
}
</style>
`;

// Adicionar CSS ao head
document.head.insertAdjacentHTML('beforeend', upsellModalCSS);

// Inicializar modal global
const upsellModal = new UpsellModal();

// Função global para exibir upsell
window.showUpsell = function(upsellData) {
    upsellModal.show(upsellData);
};

// Função global para fechar upsell
window.closeUpsell = function() {
    upsellModal.close();
};
