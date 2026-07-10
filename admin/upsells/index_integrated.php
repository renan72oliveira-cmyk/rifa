<?php
require_once '../inc/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <main class="col-md-12">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Gerenciar Upsells</h1>
                <a href="create_upsell.php" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Novo Upsell
                </a>
            </div>

            <div class="card">
                <div class="card-body">
                    <div class="text-center py-5">
                        <i class="fas fa-chart-line fa-3x text-muted mb-3"></i>
                        <h4>Sistema de Upsells</h4>
                        <p class="text-muted">Configure upsells de desistência e pós-compra com descontos progressivos!</p>
                        
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="card bg-warning text-white mb-3">
                                    <div class="card-body text-center">
                                        <i class="fas fa-shopping-cart fa-2x mb-2"></i>
                                        <h5>Upsell de Desistência</h5>
                                        <p class="mb-0">Ofereça descontos para carrinhos abandonados</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card bg-info text-white mb-3">
                                    <div class="card-body text-center">
                                        <i class="fas fa-gift fa-2x mb-2"></i>
                                        <h5>Upsell Pós-Compra</h5>
                                        <p class="mb-0">Incentive compras adicionais após a primeira</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <a href="create_upsell.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-plus"></i> Criar Primeiro Upsell
                            </a>
                            <a href="test.php" class="btn btn-outline-secondary btn-lg ms-2">
                                <i class="fas fa-cog"></i> Testar Sistema
                            </a>
                            <a href="debug.php" class="btn btn-outline-info btn-lg ms-2">
                                <i class="fas fa-bug"></i> Debug
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Estatísticas -->
            <div class="row mt-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4>0</h4>
                                    <p class="mb-0">Total de Upsells</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-chart-line fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4>0</h4>
                                    <p class="mb-0">Upsells Ativos</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4>0</h4>
                                    <p class="mb-0">Desistência</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-shopping-cart fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4>0</h4>
                                    <p class="mb-0">Pós-Compra</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-gift fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php include '../inc/footer.php'; ?>
