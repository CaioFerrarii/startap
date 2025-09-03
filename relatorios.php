<?php
require_once 'config.php';
verificarLogin();

// Período padrão (último mês)
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-d');

// Calcular estatísticas
try {
    // Total de clientes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes");
    $totalClientes = $stmt->fetchColumn();
    
    // Clientes por status
    $stmt = $pdo->query("
        SELECT status, COUNT(*) as total 
        FROM clientes 
        GROUP BY status
    ");
    $clientesPorStatus = $stmt->fetchAll();
    
    // Clientes por período
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM clientes 
        WHERE DATE(data_cadastro) BETWEEN ? AND ?
    ");
    $stmt->execute([$data_inicio, $data_fim]);
    $clientesPeriodo = $stmt->fetchColumn();
    
    // Clientes por origem
    $stmt = $pdo->query("
        SELECT origem, COUNT(*) as total 
        FROM clientes 
        GROUP BY origem 
        ORDER BY total DESC
    ");
    $clientesPorOrigem = $stmt->fetchAll();
    
    // Clientes por cidade (top 10)
    $stmt = $pdo->query("
        SELECT cidade, estado, COUNT(*) as total 
        FROM clientes 
        WHERE cidade IS NOT NULL AND cidade != '' 
        GROUP BY cidade, estado 
        ORDER BY total DESC 
        LIMIT 10
    ");
    $clientesPorCidade = $stmt->fetchAll();
    
    // Clientes por faixa etária
    $stmt = $pdo->query("
        SELECT 
            CASE 
                WHEN TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) < 18 THEN 'Menor de 18'
                WHEN TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) BETWEEN 18 AND 25 THEN '18-25 anos'
                WHEN TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) BETWEEN 26 AND 35 THEN '26-35 anos'
                WHEN TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) BETWEEN 36 AND 50 THEN '36-50 anos'
                WHEN TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) > 50 THEN 'Mais de 50'
                ELSE 'Não informado'
            END as faixa_etaria,
            COUNT(*) as total
        FROM clientes 
        GROUP BY faixa_etaria 
        ORDER BY total DESC
    ");
    $clientesPorIdade = $stmt->fetchAll();
    
    // Evolução mensal (últimos 12 meses)
    $stmt = $pdo->query("
        SELECT 
            DATE_FORMAT(data_cadastro, '%Y-%m') as mes,
            COUNT(*) as total
        FROM clientes 
        WHERE data_cadastro >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(data_cadastro, '%Y-%m')
        ORDER BY mes ASC
    ");
    $evolucaoMensal = $stmt->fetchAll();
    
    // Interações por tipo (último mês)
    $stmt = $pdo->query("
        SELECT tipo, COUNT(*) as total 
        FROM interacoes 
        WHERE data_interacao >= DATE_SUB(NOW(), INTERVAL 1 MONTH)
        GROUP BY tipo 
        ORDER BY total DESC
    ");
    $interacoesPorTipo = $stmt->fetchAll();
    
    // Top 10 usuários que mais cadastraram
    $stmt = $pdo->query("
        SELECT u.nome, COUNT(c.id) as total
        FROM usuarios u
        LEFT JOIN clientes c ON u.id = c.usuario_cadastro
        GROUP BY u.id, u.nome
        HAVING total > 0
        ORDER BY total DESC
        LIMIT 10
    ");
    $topUsuarios = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $erro = "Erro ao gerar relatórios: " . $e->getMessage();
}

include 'include/header.php';
?>

<div class="page-content">
    <div class="page-header">
        <div class="header-content">
            <h1><i class="fas fa-chart-bar"></i> Relatórios e Análises</h1>
            <p>Dados estatísticos e análises do sistema</p>
        </div>
        <div class="header-actions">
            <button onclick="exportarRelatorio()" class="btn btn-primary">
                <i class="fas fa-download"></i> Exportar
            </button>
            <button onclick="imprimirRelatorio()" class="btn btn-outline">
                <i class="fas fa-print"></i> Imprimir
            </button>
        </div>
    </div>

    <!-- Filtros de Período -->
    <div class="filters-section">
        <div class="filters-card">
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label for="data_inicio">Data Início:</label>
                    <input type="date" name="data_inicio" id="data_inicio" value="<?php echo $data_inicio; ?>" class="form-control">
                </div>
                
                <div class="filter-group">
                    <label for="data_fim">Data Fim:</label>
                    <input type="date" name="data_fim" id="data_fim" value="<?php echo $data_fim; ?>" class="form-control">
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Aplicar Filtro
                    </button>
                    <a href="relatorios.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Limpar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <?php if (isset($erro)): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <?php echo $erro; ?>
    </div>
    <?php else: ?>

    <!-- Resumo Geral -->
 <link rel="stylesheet" href="assets/styles.css">

    <div class="stats-section">
        <h2><i class="fas fa-chart-line"></i> Resumo Geral</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($totalClientes); ?></h3>
                    <p>Total de Clientes</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: var(--success-color);">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="stat-content">
                    <h3>
                        <?php 
                        $ativos = array_filter($clientesPorStatus, function($item) { return $item['status'] == 'ativo'; });
                        echo $ativos ? number_format($ativos[0]['total']) : '0';
                        ?>
                    </h3>
                    <p>Clientes Ativos</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: var(--warning-color);">
                    <i class="fas fa-user-clock"></i>
                </div>
                <div class="stat-content">
                    <h3>
                    
                    </h3>
                    <p>Prospectos</p>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon" style="background: var(--info-color);">
                    <i class="fas fa-calendar-plus"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($clientesPeriodo); ?></h3>
                    <p>No Período Selecionado</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Gráficos -->
    <div class="charts-section">
        <div class="charts-grid">
            <!-- Clientes por Status -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-pie"></i> Clientes por Status</h3>
                </div>
                <div class="chart-body">
                    <canvas id="statusChart" width="400" height="300"></canvas>
                </div>
            </div>

            <!-- Evolução Mensal -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-line"></i> Evolução Mensal</h3>
                </div>
                <div class="chart-body">
                    <canvas id="evolucaoChart" width="400" height="300"></canvas>
                </div>
            </div>

            <!-- Clientes por Origem -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-bar"></i> Clientes por Origem</h3>
                </div>
                <div class="chart-body">
                    <canvas id="origemChart" width="400" height="300"></canvas>
                </div>
            </div>

            <!-- Faixa Etária -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3><i class="fas fa-chart-donut"></i> Faixa Etária</h3>
                </div>
                <div class="chart-body">
                    <canvas id="idadeChart" width="400" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabelas de Dados -->
    <div class="tables-section">
        <div class="tables-grid">
            <!-- Top Cidades -->
            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-map-marker-alt"></i> Top 10 Cidades</h3>
                </div>
                <div class="table-body">
                    <?php if (count($clientesPorCidade) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Cidade</th>
                                <th>Estado</th>
                                <th>Quantidade</th>
                                <th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($clientesPorCidade as $cidade): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cidade['cidade']); ?></td>
                                <td><?php echo htmlspecialchars($cidade['estado']); ?></td>
                                <td><?php echo number_format($cidade['total']); ?></td>
                                <td><?php echo number_format(($cidade['total'] / $totalClientes) * 100, 1); ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-data">
                        <i class="fas fa-map"></i>
                        <p>Nenhum dado de localização disponível</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Top Usuários -->
            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-trophy"></i> Top Usuários</h3>
                </div>
                <div class="table-body">
                    <?php if (count($topUsuarios) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Usuário</th>
                                <th>Clientes Cadastrados</th>
                                <th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($topUsuarios as $usuario): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($usuario['nome']); ?></td>
                                <td><?php echo number_format($usuario['total']); ?></td>
                                <td><?php echo number_format(($usuario['total'] / $totalClientes) * 100, 1); ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-data">
                        <i class="fas fa-user-friends"></i>
                        <p>Nenhum dado de usuário disponível</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Interações por Tipo -->
            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-comments"></i> Interações (Último Mês)</h3>
                </div>
                <div class="table-body">
                    <?php if (count($interacoesPorTipo) > 0): ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Quantidade</th>
                                <th>%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $totalInteracoes = array_sum(array_column($interacoesPorTipo, 'total'));
                            foreach($interacoesPorTipo as $interacao): 
                            ?>
                            <tr>
                                <td><?php echo ucfirst($interacao['tipo']); ?></td>
                                <td><?php echo number_format($interacao['total']); ?></td>
                                <td><?php echo number_format(($interacao['total'] / $totalInteracoes) * 100, 1); ?>%</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="empty-data">
                        <i class="fas fa-comment-slash"></i>
                        <p>Nenhuma interação registrada</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Análise de Conversão -->
            <div class="table-card">
                <div class="table-header">
                    <h3><i class="fas fa-funnel-dollar"></i> Taxa de Conversão</h3>
                </div>
                <div class="table-body">
                    <table class="data-table">
                        <tbody>
                            <tr>
                                <td>Total de Prospectos</td>
                                <td>
                                    <?php 
                                    $prospectos = array_filter($clientesPorStatus, function($item) { return $item['status'] == 'prospecto'; });
                                    $numProspectos = $prospectos ? $prospectos[1]['total'] :1 ;
                                    echo number_format($numProspectos);
                                    ?>
                                </td>
                            </tr>
                            <tr>
                                <td>Total de Clientes Ativos</td>
                                <td>
                                    <?php 
                                    $ativos = array_filter($clientesPorStatus, function($item) { return $item['status'] == 'ativo'; });
                                    $numAtivos = $ativos ? $ativos[0]['total'] : 0;
                                    echo number_format($numAtivos);
                                    ?>
                                </td>
                            </tr>
                            <tr class="highlight">
                                <td><strong>Taxa de Conversão</strong></td>
                                <td>
                                    <strong>
                                        <?php 
                                        if ($numProspectos > 0) {
                                            echo number_format(($numAtivos / ($numProspectos + $numAtivos)) * 100, 1) . '%';
                                        } else {
                                            echo '0%';
                                        }
                                        ?>
                                    </strong>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php endif; ?>
</div>

<style>
.stats-section {
    margin-bottom: 2rem;
}

.stats-section h2 {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-color);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.stats-section h2 i {
    color: var(--primary-color);
}

.charts-section {
    margin-bottom: 2rem;
}

.charts-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 2rem;
}

.chart-card {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    overflow: hidden;
}

.chart-header {
    padding: 1.5rem;
    border-bottom: 1px solid var(--border-color);
    background: #f8fafc;
}

.chart-header h3 {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--text-color);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.chart-header h3 i {
    color: var(--primary-color);
}

.chart-body {
    padding: 1.5rem;
    position: relative;
    height: 300px;
}

.tables-section {
    margin-bottom: 2rem;
}

.tables-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
    gap: 2rem;
}

.table-card {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    overflow: hidden;
}

.table-header {
    padding: 1.5rem;
    border-bottom: 1px solid var(--border-color);
    background: #f8fafc;
}

.table-header h3 {
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--text-color);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.table-header h3 i {
    color: var(--primary-color);
}

.table-body {
    max-height: 400px;
    overflow-y: auto;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
}

.data-table th {
    background: #f8fafc;
    padding: 0.75rem 1rem;
    text-align: left;
    font-weight: 600;
    color: var(--text-color);
    border-bottom: 1px solid var(--border-color);
    font-size: 0.9rem;
    position: sticky;
    top: 0;
    z-index: 10;
}

.data-table td {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.9rem;
    color: var(--text-color);
}

.data-table tr:hover {
    background: #f8fafc;
}

.data-table tr.highlight {
    background: #eff6ff;
    font-weight: 600;
}

.empty-data {
    text-align: center;
    padding: 3rem 2rem;
    color: var(--text-muted);
}

.empty-data i {
    font-size: 2rem;
    color: var(--border-color);
    margin-bottom: 0.5rem;
}

@media (max-width: 768px) {
    .charts-grid {
        grid-template-columns: 1fr;
    }
    
    .tables-grid {
        grid-template-columns: 1fr;
    }
    
    .chart-body {
        height: 250px;
    }
}

@media print {
    .header-actions,
    .filters-section {
        display: none !important;
    }
    
    .charts-grid {
        grid-template-columns: 1fr 1fr;
    }
    
    .chart-body {
        height: 200px;
    }
}
</style>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Dados do PHP para JavaScript
const statusData = <?php echo json_encode($clientesPorStatus); ?>;
const origemData = <?php echo json_encode($clientesPorOrigem); ?>;
const evolucaoData = <?php echo json_encode($evolucaoMensal); ?>;
const idadeData = <?php echo json_encode($clientesPorIdade); ?>;

// Configurações de cores
const colors = {
    primary: '#4f46e5',
    success: '#10b981',
    warning: '#f59e0b',
    danger: '#ef4444',
    info: '#3b82f6',
    secondary: '#6b7280'
};

// Gráfico de Status
const statusChart = new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: statusData.map(item => {
            switch(item.status) {
                case 'ativo': return 'Ativos';
                case 'inativo': return 'Inativos';
                case 'prospecto': return 'Prospectos';
                default: return item.status;
            }
        }),
        datasets: [{
            data: statusData.map(item => item.total),
            backgroundColor: [colors.success, colors.danger, colors.warning],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    usePointStyle: true,
                    padding: 20
                }
            }
        }
    }
});

// Gráfico de Evolução Mensal
const evolucaoChart = new Chart(document.getElementById('evolucaoChart'), {
    type: 'line',
    data: {
        labels: evolucaoData.map(item => {
            const [ano, mes] = item.mes.split('-');
            return new Intl.DateTimeFormat('pt-BR', { month: 'short', year: '2-digit' })
                .format(new Date(ano, mes - 1));
        }),
        datasets: [{
            label: 'Novos Clientes',
            data: evolucaoData.map(item => item.total),
            borderColor: colors.primary,
            backgroundColor: colors.primary + '20',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});

// Gráfico de Origem
const origemChart = new Chart(document.getElementById('origemChart'), {
    type: 'bar',
    data: {
        labels: origemData.map(item => item.origem.charAt(0).toUpperCase() + item.origem.slice(1)),
        datasets: [{
            data: origemData.map(item => item.total),
            backgroundColor: [
                colors.primary,
                colors.info,
                colors.success,
                colors.warning,
                colors.secondary,
                colors.danger
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    precision: 0
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});

// Gráfico de Faixa Etária
const idadeChart = new Chart(document.getElementById('idadeChart'), {
    type: 'pie',
    data: {
        labels: idadeData.map(item => item.faixa_etaria),
        datasets: [{
            data: idadeData.map(item => item.total),
            backgroundColor: [
                colors.info,
                colors.primary,
                colors.success,
                colors.warning,
                colors.secondary,
                colors.danger
            ],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    usePointStyle: true,
                    padding: 15,
                    font: {
                        size: 11
                    }
                }
            }
        }
    }
});

// Funções de exportação e impressão
function exportarRelatorio() {
    const formato = prompt('Escolha o formato:\n1 - PDF\n2 - Excel\n3 - CSV', '1');
    
    let url = 'exportar_relatorio.php?';
    url += 'data_inicio=' + document.getElementById('data_inicio').value;
    url += '&data_fim=' + document.getElementById('data_fim').value;
    
    switch(formato) {
        case '1':
            url += '&formato=pdf';
            break;
        case '2':
            url += '&formato=excel';
            break;
        case '3':
            url += '&formato=csv';
            break;
        default:
            return;
    }
    
    window.open(url, '_blank');
}

function imprimirRelatorio() {
    window.print();
}

// Atualizar gráficos quando dados mudarem
document.addEventListener('DOMContentLoaded', function() {
    // Animação de entrada dos gráficos
    const charts = [statusChart, evolucaoChart, origemChart, idadeChart];
    
    charts.forEach((chart, index) => {
        setTimeout(() => {
            chart.update();
        }, index * 200);
    });
});
</script>

<?php include 'footer.html'; ?>

