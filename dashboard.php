<?php
require_once 'config.php';
verificarLogin();

// Buscar estatísticas
try {
    // Total de clientes
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes");
    $totalClientes = $stmt->fetchColumn();
    
    // Clientes ativos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes WHERE status = 'ativo'");
    $clientesAtivos = $stmt->fetchColumn();
    
    // Clientes prospectos
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes WHERE status = 'prospecto'");
    $clientesProspectos = $stmt->fetchColumn();
    
    // Clientes cadastrados hoje
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clientes WHERE DATE(data_cadastro) = CURDATE()");
    $clientesHoje = $stmt->fetchColumn();
    
    // Últimos clientes cadastrados
    $stmt = $pdo->query("SELECT id, nome, email, telefone, status, data_cadastro FROM clientes ORDER BY data_cadastro DESC LIMIT 5");
    $ultimosClientes = $stmt->fetchAll();
    
    // Clientes por status para o gráfico
    $stmt = $pdo->query("SELECT status, COUNT(*) as total FROM clientes GROUP BY status");
    $clientesPorStatus = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $erro = "Erro ao carregar dados: " . $e->getMessage();
}

include 'include/header.php';
?>

<div class="dashboard">
<header> 
    <div class="page-header">
        <h1><i class="fas fa-tachometer-alt"></i> Dashboard</h1>
        <p>Bem-vindo, <?php echo $_SESSION['usuario_nome']; ?>!</p>
        <link rel="stylesheet" href="assets/styles.css">
    </div>

</header>
    <!-- Cards de Estatísticas -->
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

        <div class="stat-card active">
            <div class="stat-icon">
                <i class="fas fa-user-check"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo number_format($clientesAtivos); ?></h3>
                <p>Clientes Ativos</p>
            </div>
        </div>

        <div class="stat-card prospect">
            <div class="stat-icon">
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo number_format($clientesProspectos); ?></h3>
                <p>Prospectos</p>
            </div>
        </div>

        <div class="stat-card today">
            <div class="stat-icon">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo number_format($clientesHoje); ?></h3>
                <p>Cadastrados Hoje</p>
            </div>
        </div>
    </div>

    <div class="dashboard-content">
        <!-- Gráfico de Clientes por Status -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3><i class="fas fa-chart-pie"></i> Clientes por Status</h3>
            </div>
            <div class="card-body">
                <canvas id="statusChart" width="400" height="200"></canvas>
            </div>
        </div>

        <!-- Últimos Clientes Cadastrados -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3><i class="fas fa-history"></i> Últimos Clientes Cadastrados</h3>
                <a href="clientes.php" class="btn btn-sm btn-outline">Ver Todos</a>
            </div>
            <div class="card-body">
                <?php if (count($ultimosClientes) > 0): ?>
                <div class="recent-clients">
                    <?php foreach($ultimosClientes as $cliente): ?>
                    <div class="client-item">
                        <div class="client-avatar">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="client-info">
                            <h4><?php echo htmlspecialchars($cliente['nome']); ?></h4>
                            <p><?php echo htmlspecialchars($cliente['email']); ?></p>
                            <small><?php echo formatarTelefone($cliente['telefone']); ?></small>
                        </div>
                        <div class="client-status">
                            <span class="status-badge status-<?php echo $cliente['status']; ?>">
                                <?php echo ucfirst($cliente['status']); ?>
                            </span>
                            <small><?php echo date('d/m/Y H:i', strtotime($cliente['data_cadastro'])); ?></small>
                        </div>
                        <div class="client-actions">
                            <a href="editar.php?id=<?php echo $cliente['id']; ?>" class="btn btn-sm btn-outline">
                                <i class="fas fa-edit"></i>
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h4>Nenhum cliente cadastrado</h4>
                    <p>Comece cadastrando seu primeiro cliente!</p>
                    <a href="cadastro.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Cadastrar Cliente
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Ações Rápidas -->
    <div class="quick-actions">
        <h3><i class="fas fa-bolt"></i> Ações Rápidas</h3>
        <div class="actions-grid">
            <a href="cadastro.php" class="action-card">
                <i class="fas fa-user-plus"></i>
                <span>Novo Cliente</span>
            </a>
            <a href="clientes.php" class="action-card">
                <i class="fas fa-list"></i>
                <span>Listar Clientes</span>
            </a>
            <a href="clientes.php?status=prospecto" class="action-card">
                <i class="fas fa-search"></i>
                <span>Prospectos</span>
            </a>
            <a href="relatorios.php" class="action-card">
                <i class="fas fa-chart-bar"></i>
                <span>Relatórios</span>
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Gráfico de Pizza - Clientes por Status
const ctx = document.getElementById('statusChart').getContext('2d');
const statusData = <?php echo json_encode($clientesPorStatus); ?>;

const labels = statusData.map(item => {
    switch(item.status) {
        case 'ativo': return 'Ativos';
        case 'inativo': return 'Inativos';
        case 'prospecto': return 'Prospectos';
        default: return item.status;
    }
});

const data = statusData.map(item => item.total);
const colors = ['#28a745', '#dc3545', '#ffc107'];

const statusChart = new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: labels,
        datasets: [{
            data: data,
            backgroundColor: colors,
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

// Animação nos cards de estatísticas
document.addEventListener('DOMContentLoaded', function() {
    const statCards = document.querySelectorAll('.stat-card');
    
    statCards.forEach((card, index) => {
        setTimeout(() => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.5s ease';
            
            setTimeout(() => {
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 100);
        }, index * 100);
    });
});
</script>

<?php include 'footer.html'; ?>

