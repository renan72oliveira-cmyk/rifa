<div style="padding: 20px; max-width: 1200px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
        <h1 style="font-size: 24px; font-weight: bold; color: #333;">Gerenciar Upsells</h1>
        <a href="create_upsell.php" style="background: #7c3aed; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center;">
            <i class="fa-duotone fa-plus" style="margin-right: 8px;"></i> Novo Upsell
        </a>
    </div>

    <div style="background: white; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin-bottom: 30px;">
        <div style="padding: 40px; text-align: center;">
            <i class="fa-duotone fa-chart-line" style="font-size: 64px; color: #9ca3af; margin-bottom: 20px;"></i>
            <h2 style="font-size: 20px; font-weight: bold; color: #333; margin-bottom: 10px;">Sistema de Upsells</h2>
            <p style="color: #6b7280; margin-bottom: 30px;">Configure upsells de desistência e pós-compra com descontos progressivos!</p>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div style="background: #eab308; color: white; border-radius: 12px; padding: 30px;">
                    <div style="text-align: center;">
                        <i class="fa-duotone fa-shopping-cart" style="font-size: 32px; margin-bottom: 15px;"></i>
                        <h3 style="font-size: 18px; font-weight: bold; margin-bottom: 10px;">Upsell de Desistência</h3>
                        <p style="font-size: 14px; opacity: 0.9;">Ofereça descontos para carrinhos abandonados</p>
                    </div>
                </div>
                <div style="background: #3b82f6; color: white; border-radius: 12px; padding: 30px;">
                    <div style="text-align: center;">
                        <i class="fa-duotone fa-gift" style="font-size: 32px; margin-bottom: 15px;"></i>
                        <h3 style="font-size: 18px; font-weight: bold; margin-bottom: 10px;">Upsell Pós-Compra</h3>
                        <p style="font-size: 14px; opacity: 0.9;">Incentive compras adicionais após a primeira</p>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 15px;">
                <a href="create_upsell.php" style="background: #7c3aed; color: white; padding: 15px 30px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; font-weight: bold;">
                    <i class="fa-duotone fa-plus" style="margin-right: 8px;"></i> Criar Primeiro Upsell
                </a>
                <a href="test.php" style="background: white; color: #374151; border: 1px solid #d1d5db; padding: 15px 30px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center;">
                    <i class="fa-duotone fa-cog" style="margin-right: 8px;"></i> Testar Sistema
                </a>
                <a href="debug.php" style="background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd; padding: 15px 30px; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center;">
                    <i class="fa-duotone fa-bug" style="margin-right: 8px;"></i> Debug
                </a>
            </div>
        </div>
    </div>

    <!-- Estatísticas -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
        <div style="background: #7c3aed; color: white; border-radius: 12px; padding: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="font-size: 24px; font-weight: bold; margin: 0;">0</h3>
                    <p style="font-size: 14px; opacity: 0.9; margin: 5px 0 0 0;">Total de Upsells</p>
                </div>
                <i class="fa-duotone fa-chart-line" style="font-size: 32px; opacity: 0.75;"></i>
            </div>
        </div>
        
        <div style="background: #059669; color: white; border-radius: 12px; padding: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="font-size: 24px; font-weight: bold; margin: 0;">0</h3>
                    <p style="font-size: 14px; opacity: 0.9; margin: 5px 0 0 0;">Upsells Ativos</p>
                </div>
                <i class="fa-duotone fa-check-circle" style="font-size: 32px; opacity: 0.75;"></i>
            </div>
        </div>
        
        <div style="background: #d97706; color: white; border-radius: 12px; padding: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="font-size: 24px; font-weight: bold; margin: 0;">0</h3>
                    <p style="font-size: 14px; opacity: 0.9; margin: 5px 0 0 0;">Desistência</p>
                </div>
                <i class="fa-duotone fa-shopping-cart" style="font-size: 32px; opacity: 0.75;"></i>
            </div>
        </div>
        
        <div style="background: #2563eb; color: white; border-radius: 12px; padding: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h3 style="font-size: 24px; font-weight: bold; margin: 0;">0</h3>
                    <p style="font-size: 14px; opacity: 0.9; margin: 5px 0 0 0;">Pós-Compra</p>
                </div>
                <i class="fa-duotone fa-gift" style="font-size: 32px; opacity: 0.75;"></i>
            </div>
        </div>
    </div>
</div>