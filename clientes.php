<?php
require_once 'config.php';
verificarLogin();

// Filtros
$status = isset($_GET['status']) ? $_GET['status'] : '';
$busca = isset($_GET['busca']) ? limparDados($_GET['busca']) : '';
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$registrosPorPagina = 10;
$offset = ($pagina - 1) * $registrosPorPagina;

// Construir query com filtros
$where = [];
$params = [];

if (!empty($status)) {
    $where[] = "status = ?";
    $params[] = $status;
}

if (!empty($busca)) {
    $where[] = "(nome LIKE ? OR email LIKE ? OR telefone LIKE ? OR cpf LIKE ?)";
    $params[] = "%$busca%";
    $params[] = "%$busca%";
    $params[] = "%$busca%";
    $params[] = "%$busca%";
}

$whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

try {
    // Contar total de registros
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM clientes $whereClause");
    $stmtCount->execute($params);
    $totalRegistros = $stmtCount->fetchColumn();
    $totalPaginas = ceil($totalRegistros / $registrosPorPagina);
    
    // Buscar clientes
    $sql = "SELECT id, nome, email, telefone, celular, cpf, cidade, estado, profissao, status, data_cadastro 
            FROM clientes $whereClause 
            ORDER BY data_cadastro DESC 
            LIMIT $registrosPorPagina OFFSET $offset";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $clientes = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $erro = "Erro ao buscar clientes: " . $e->getMessage();
}

include 'include/header.php';
?>

<div class="page-content">
<link rel="stylesheet" href="assets/styles.css">

    <div class="page-header">
        <div class="header-content">
            <h1><i class="fas fa-users"></i> Gerenciar Clientes</h1>
            <p>Total: <?php echo number_format($totalRegistros); ?> clientes</p>
        </div>
        <div class="header-actions">
            <a href="cadastro.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Novo Cliente
            </a>
        </div>
    </div>

    <!-- Filtros -->
    <div class="filters-section">
        <div class="filters-card">
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label for="busca">Buscar:</label>
                    <input type="text" name="busca" id="busca" value="<?php echo htmlspecialchars($busca); ?>" 
                           placeholder="Nome, email, telefone ou CPF...">
                </div>
                
                <div class="filter-group">
                    <label for="status">Status:</label>
                    <select name="status" id="status">
                        <option value="">Todos</option>
                        <option value="ativo" <?php echo $status == 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                        <option value="inativo" <?php echo $status == 'inativo' ? 'selected' : ''; ?>>Inativo</option>
                        <option value="prospecto" <?php echo $status == 'prospecto' ? 'selected' : ''; ?>>Prospecto</option>
                    </select>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-outline">
                        <i class="fas fa-search"></i> Filtrar
                    </button>
                    <a href="clientes.php" class="btn btn-outline">
                        <i class="fas fa-times"></i> Limpar
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Lista de Clientes -->
    <div class="clients-section">
        <?php if (isset($erro)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $erro; ?>
        </div>
        <?php endif; ?>

        <?php if (count($clientes) > 0): ?>
        <div class="clients-grid">
            <?php foreach($clientes as $cliente): ?>
            <div class="client-card">
                <div class="client-header">
                    <div class="client-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="client-basic">
                        <h3><?php echo htmlspecialchars($cliente['nome']); ?></h3>
                        <p class="client-email"><?php echo htmlspecialchars($cliente['email']); ?></p>
                        <span class="status-badge status-<?php echo $cliente['status']; ?>">
                            <?php echo ucfirst($cliente['status']); ?>
                        </span>
                    </div>
                </div>
                
                <div class="client-details">
                    <div class="detail-item">
                        <i class="fas fa-phone"></i>
                        <span><?php echo formatarTelefone($cliente['telefone']); ?></span>
                    </div>
                    
                    <?php if ($cliente['celular']): ?>
                    <div class="detail-item">
                        <i class="fas fa-mobile-alt"></i>
                        <span><?php echo formatarTelefone($cliente['celular']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($cliente['cpf']): ?>
                    <div class="detail-item">
                        <i class="fas fa-id-card"></i>
                        <span><?php echo formatarCPF($cliente['cpf']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($cliente['cidade'] && $cliente['estado']): ?>
                    <div class="detail-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo htmlspecialchars($cliente['cidade'] . '/' . $cliente['estado']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($cliente['profissao']): ?>
                    <div class="detail-item">
                        <i class="fas fa-briefcase"></i>
                        <span><?php echo htmlspecialchars($cliente['profissao']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="detail-item">
                        <i class="fas fa-calendar"></i>
                        <span>Cadastrado em <?php echo date('d/m/Y', strtotime($cliente['data_cadastro'])); ?></span>
                    </div>
                </div>
                
                <div class="client-actions">
                    <a href="editar.php?id=<?php echo $cliente['id']; ?>" class="btn btn-sm btn-outline" title="Editar">
                        <i class="fas fa-edit"></i> Editar
                    </a>
                    <a href="ver.php?id=<?php echo $cliente['id']; ?>" class="btn btn-sm btn-primary" title="Ver Detalhes">
                        <i class="fas fa-eye"></i> Ver
                    </a>
                    <button onclick="confirmarExclusao(<?php echo $cliente['id']; ?>, '<?php echo htmlspecialchars($cliente['nome']); ?>')" 
                            class="btn btn-sm btn-danger" title="Excluir">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Paginação -->
        <?php if ($totalPaginas > 1): ?>
        <div class="pagination">
            <div class="pagination-info">
                Página <?php echo $pagina; ?> de <?php echo $totalPaginas; ?> 
                (<?php echo number_format($totalRegistros); ?> registros)
            </div>
            
            <div class="pagination-nav">
                <?php if ($pagina > 1): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => 1])); ?>" class="page-link">
                    <i class="fas fa-angle-double-left"></i>
                </a>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])); ?>" class="page-link">
                    <i class="fas fa-angle-left"></i>
                </a>
                <?php endif; ?>
                
                <?php 
                $inicio = max(1, $pagina - 2);
                $fim = min($totalPaginas, $pagina + 2);
                
                for ($i = $inicio; $i <= $fim; $i++): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $i])); ?>" 
                   class="page-link <?php echo $i == $pagina ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($pagina < $totalPaginas): ?>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])); ?>" class="page-link">
                    <i class="fas fa-angle-right"></i>
                </a>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['pagina' => $totalPaginas])); ?>" class="page-link">
                    <i class="fas fa-angle-double-right"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-users"></i>
            <h3>Nenhum cliente encontrado</h3>
            <?php if (!empty($busca) || !empty($status)): ?>
            <p>Tente ajustar os filtros de busca.</p>
            <a href="clientes.php" class="btn btn-outline">Limpar Filtros</a>
            <?php else: ?>
            <p>Comece cadastrando seu primeiro cliente!</p>
            <a href="cadastro.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Cadastrar Cliente
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal de Confirmação de Exclusão -->
<div id="modalExclusao" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Exclusão</h3>
            <button type="button" class="modal-close" onclick="fecharModal()">&times;</button>
        </div>
        <div class="modal-body">
            <p>Tem certeza que deseja excluir o cliente <strong id="nomeCliente"></strong>?</p>
            <p class="text-danger">Esta ação não pode ser desfeita!</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="fecharModal()">Cancelar</button>
            <a href="#" id="linkExclusao" class="btn btn-danger">
                <i class="fas fa-trash"></i> Excluir
            </a>
        </div>
    </div>
</div>

<script>
// Função para confirmar exclusão
function confirmarExclusao(id, nome) {
    document.getElementById('nomeCliente').textContent = nome;
    document.getElementById('linkExclusao').href = 'deletar.php?id=' + id;
    document.getElementById('modalExclusao').style.display = 'block';
}

// Função para fechar modal
function fecharModal() {
    document.getElementById('modalExclusao').style.display = 'none';
}

// Fechar modal ao clicar fora
window.onclick = function(event) {
    const modal = document.getElementById('modalExclusao');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}

// Auto-submit do formulário de busca
document.addEventListener('DOMContentLoaded', function() {
    const buscaInput = document.getElementById('busca');
    const statusSelect = document.getElementById('status');
    
    let timeout;
    buscaInput.addEventListener('input', function() {
        clearTimeout(timeout);
        timeout = setTimeout(() => {
            this.form.submit();
        }, 1000);
    });
    
    statusSelect.addEventListener('change', function() {
        this.form.submit();
    });
});
</script>

<?php include 'footer.html'; ?>

