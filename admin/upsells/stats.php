<?php
require_once '../inc/sess_auth.php';
require_once '../../config.php';
require_once '../../classes/UpsellManager.php';

$db = new DBConnection();
$conn = $db->conn;
$upsellManager = new UpsellManager($conn);

// Buscar estatísticas
$stats = $upsellManager->getUpsellStats();

// Buscar dados para gráficos
$sql = "SELECT 
            DATE(uh.shown_at) as date,
            COUNT(*) as shown,
            SUM(CASE WHEN uh.status = 'clicked' THEN 1 ELSE 0 END) as clicked,
            SUM(CASE WHEN uh.status = 'converted' THEN 1 ELSE 0 END) as converted,
            SUM(CASE WHEN uh.status = 'converted' THEN uh.final_price ELSE 0 END) as revenue
        FROM upsell_history uh
        WHERE uh.shown_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(uh.shown_at)
        ORDER BY date DESC";

$result = $conn->query($sql);
$chart_data = [];
while ($row = $result->fetch_assoc()) {
    $chart_data[] = $row;
}

// Buscar estatísticas por upsell
$upsell_stats = [];
foreach ($stats as $stat) {
    $upsell_stats[] = [
        'name' => $stat['upsell_name'],
        'type' => $stat['type'],
        'shown' => $stat['total_shown'],
        'clicked' => $stat['total_clicked'],
        'converted' => $stat['total_converted'],
        'click_rate' => $stat['click_rate'],
        'conversion_rate' => $stat['conversion_rate'],
        'revenue' => $stat['total_revenue']
    ];
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estatísticas de Upsells - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../inc/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../inc/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Estatísticas de Upsells</h1>
                    <div class="btn-group">
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </a>
                        <a href="cron_upsells.php?admin=1" class="btn btn-primary">
                            <i class="fas fa-play"></i> Executar Cron
                        </a>
                    </div>
                </div>

                <!-- Cards de resumo -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h4><?php echo array_sum(array_column($upsell_stats, 'shown')); ?></h4>
                                        <p class="mb-0">Total Exibidos</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-eye fa-2x"></i>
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
                                        <h4><?php echo array_sum(array_column($upsell_stats, 'clicked')); ?></h4>
                                        <p class="mb-0">Total Cliques</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-mouse-pointer fa-2x"></i>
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
                                        <h4><?php echo array_sum(array_column($upsell_stats, 'converted')); ?></h4>
                                        <p class="mb-0">Total Conversões</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-check-circle fa-2x"></i>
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
                                        <h4>R$ <?php echo number_format(array_sum(array_column($upsell_stats, 'revenue')), 2, ',', '.'); ?></h4>
                                        <p class="mb-0">Receita Total</p>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-dollar-sign fa-2x"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráfico de performance -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Performance dos Últimos 30 Dias</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="performanceChart" height="100"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabela de estatísticas por upsell -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Estatísticas por Upsell</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Nome</th>
                                                <th>Tipo</th>
                                                <th>Exibidos</th>
                                                <th>Cliques</th>
                                                <th>Taxa de Clique</th>
                                                <th>Conversões</th>
                                                <th>Taxa de Conversão</th>
                                                <th>Receita</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($upsell_stats as $stat): ?>
                                                <tr>
                                                    <td><strong><?php echo htmlspecialchars($stat['name']); ?></strong></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $stat['type'] == 'abandonment' ? 'warning' : 'info'; ?>">
                                                            <?php echo $stat['type'] == 'abandonment' ? 'Desistência' : 'Pós-Compra'; ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo number_format($stat['shown']); ?></td>
                                                    <td><?php echo number_format($stat['clicked']); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $stat['click_rate'] >= 10 ? 'success' : ($stat['click_rate'] >= 5 ? 'warning' : 'danger'); ?>">
                                                            <?php echo number_format($stat['click_rate'], 1); ?>%
                                                        </span>
                                                    </td>
                                                    <td><?php echo number_format($stat['converted']); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $stat['conversion_rate'] >= 5 ? 'success' : ($stat['conversion_rate'] >= 2 ? 'warning' : 'danger'); ?>">
                                                            <?php echo number_format($stat['conversion_rate'], 1); ?>%
                                                        </span>
                                                    </td>
                                                    <td>R$ <?php echo number_format($stat['revenue'], 2, ',', '.'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Insights e recomendações -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Insights e Recomendações</h5>
                            </div>
                            <div class="card-body">
                                <?php
                                $total_shown = array_sum(array_column($upsell_stats, 'shown'));
                                $total_clicked = array_sum(array_column($upsell_stats, 'clicked'));
                                $total_converted = array_sum(array_column($upsell_stats, 'converted'));
                                $avg_click_rate = $total_shown > 0 ? ($total_clicked / $total_shown) * 100 : 0;
                                $avg_conversion_rate = $total_shown > 0 ? ($total_converted / $total_shown) * 100 : 0;
                                ?>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>📊 Análise Geral</h6>
                                        <ul>
                                            <li>Taxa média de clique: <strong><?php echo number_format($avg_click_rate, 1); ?>%</strong></li>
                                            <li>Taxa média de conversão: <strong><?php echo number_format($avg_conversion_rate, 1); ?>%</strong></li>
                                            <li>Receita total gerada: <strong>R$ <?php echo number_format(array_sum(array_column($upsell_stats, 'revenue')), 2, ',', '.'); ?></strong></li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>💡 Recomendações</h6>
                                        <ul>
                                            <?php if ($avg_click_rate < 5): ?>
                                                <li class="text-warning">Taxa de clique baixa - considere melhorar os títulos e descrições</li>
                                            <?php endif; ?>
                                            <?php if ($avg_conversion_rate < 2): ?>
                                                <li class="text-warning">Taxa de conversão baixa - revise os descontos oferecidos</li>
                                            <?php endif; ?>
                                            <?php if ($avg_click_rate >= 10 && $avg_conversion_rate >= 5): ?>
                                                <li class="text-success">Excelente performance! Continue com a estratégia atual</li>
                                            <?php endif; ?>
                                            <li>Monitore regularmente as estatísticas para otimizar os upsells</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Gráfico de performance
        const ctx = document.getElementById('performanceChart').getContext('2d');
        const chartData = <?php echo json_encode($chart_data); ?>;
        
        const labels = chartData.map(item => item.date).reverse();
        const shownData = chartData.map(item => item.shown).reverse();
        const clickedData = chartData.map(item => item.clicked).reverse();
        const convertedData = chartData.map(item => item.converted).reverse();
        const revenueData = chartData.map(item => item.revenue).reverse();
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Exibidos',
                        data: shownData,
                        borderColor: 'rgb(75, 192, 192)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        tension: 0.1
                    },
                    {
                        label: 'Cliques',
                        data: clickedData,
                        borderColor: 'rgb(54, 162, 235)',
                        backgroundColor: 'rgba(54, 162, 235, 0.2)',
                        tension: 0.1
                    },
                    {
                        label: 'Conversões',
                        data: convertedData,
                        borderColor: 'rgb(255, 99, 132)',
                        backgroundColor: 'rgba(255, 99, 132, 0.2)',
                        tension: 0.1
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    title: {
                        display: true,
                        text: 'Performance dos Upsells'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
