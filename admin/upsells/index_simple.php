<div class="container mx-auto px-6 py-4">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-semibold text-gray-800 dark:text-gray-200">Gerenciar Upsells</h1>
        <a href="create_upsell.php" class="inline-flex items-center px-4 py-2 text-sm font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple">
            <i class="fa-duotone fa-plus mr-2"></i> Novo Upsell
        </a>
    </div>

    <div class="bg-white dark:bg-gray-800 rounded-lg shadow mb-6">
        <div class="p-6 text-center">
            <i class="fa-duotone fa-chart-line text-6xl text-gray-400 mb-4"></i>
            <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200 mb-2">Sistema de Upsells</h2>
            <p class="text-gray-600 dark:text-gray-400 mb-6">Configure upsells de desistência e pós-compra com descontos progressivos!</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div class="bg-yellow-500 text-white rounded-lg p-6">
                    <div class="text-center">
                        <i class="fa-duotone fa-shopping-cart text-3xl mb-2"></i>
                        <h3 class="text-lg font-semibold mb-2">Upsell de Desistência</h3>
                        <p class="text-sm opacity-90">Ofereça descontos para carrinhos abandonados</p>
                    </div>
                </div>
                <div class="bg-blue-500 text-white rounded-lg p-6">
                    <div class="text-center">
                        <i class="fa-duotone fa-gift text-3xl mb-2"></i>
                        <h3 class="text-lg font-semibold mb-2">Upsell Pós-Compra</h3>
                        <p class="text-sm opacity-90">Incentive compras adicionais após a primeira</p>
                    </div>
                </div>
            </div>
            
            <div class="flex flex-wrap justify-center gap-4">
                <a href="create_upsell.php" class="inline-flex items-center px-6 py-3 text-lg font-medium leading-5 text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple">
                    <i class="fa-duotone fa-plus mr-2"></i> Criar Primeiro Upsell
                </a>
                <a href="test.php" class="inline-flex items-center px-6 py-3 text-lg font-medium leading-5 text-gray-700 transition-colors duration-150 bg-white border border-gray-300 rounded-lg active:bg-gray-50 hover:bg-gray-50 focus:outline-none focus:shadow-outline-gray">
                    <i class="fa-duotone fa-cog mr-2"></i> Testar Sistema
                </a>
                <a href="debug.php" class="inline-flex items-center px-6 py-3 text-lg font-medium leading-5 text-blue-700 transition-colors duration-150 bg-blue-100 border border-blue-300 rounded-lg active:bg-blue-50 hover:bg-blue-50 focus:outline-none focus:shadow-outline-blue">
                    <i class="fa-duotone fa-bug mr-2"></i> Debug
                </a>
            </div>
        </div>
    </div>

    <!-- Estatísticas -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-purple-600 text-white rounded-lg p-6">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="text-2xl font-bold">0</h3>
                    <p class="text-sm opacity-90">Total de Upsells</p>
                </div>
                <i class="fa-duotone fa-chart-line text-3xl opacity-75"></i>
            </div>
        </div>
        
        <div class="bg-green-600 text-white rounded-lg p-6">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="text-2xl font-bold">0</h3>
                    <p class="text-sm opacity-90">Upsells Ativos</p>
                </div>
                <i class="fa-duotone fa-check-circle text-3xl opacity-75"></i>
            </div>
        </div>
        
        <div class="bg-yellow-600 text-white rounded-lg p-6">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="text-2xl font-bold">0</h3>
                    <p class="text-sm opacity-90">Desistência</p>
                </div>
                <i class="fa-duotone fa-shopping-cart text-3xl opacity-75"></i>
            </div>
        </div>
        
        <div class="bg-blue-600 text-white rounded-lg p-6">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="text-2xl font-bold">0</h3>
                    <p class="text-sm opacity-90">Pós-Compra</p>
                </div>
                <i class="fa-duotone fa-gift text-3xl opacity-75"></i>
            </div>
        </div>
    </div>
</div>