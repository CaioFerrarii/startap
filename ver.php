<?php
require_once 'config.php';
verificarLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    setMensagem('ID do cliente inválido.', 'error');
    header("Location: clientes.php");
    exit();
}

// Buscar dados do cliente
try {
    $stmt = $pdo->prepare("
        SELECT c.*, u.nome as usuario_nome 
        FROM clientes c 
        LEFT JOIN usuarios u ON c.usuario_cadastro = u.id 
        WHERE c.id = ?
    ");
    $stmt->execute([$id]);
    $cliente = $stmt->fetch();
    
    if (!$cliente) {
        setMensagem('Cliente não encontrado.', 'error');
        header("Location: clientes.php");
        exit();
    }
    
    // Buscar interações do cliente
    $stmt = $pdo->prepare("
        SELECT i.*, u.nome as usuario_nome 
        FROM interacoes i 
        LEFT JOIN usuarios u ON i.usuario_id = u.id 
        WHERE i.cliente_id = ? 
        ORDER BY i.data_interacao DESC
    ");
    $stmt->execute([$id]);
    $interacoes = $stmt->fetchAll();
    
} catch(PDOException $e) {
    setMensagem('Erro ao buscar dados do cliente.', 'error');
    header("Location: clientes.php");
    exit();
}

include 'include/header.php';
?>

<div class="page-content">
<link rel="stylesheet" href="assets/styles.css">

    <div class="page-header">
        <div class="header-content">
            <h1><i class="fas fa-user"></i> <?php echo htmlspecialchars($cliente['nome']); ?></h1>
            <p>Detalhes completos do cliente</p>
        </div>
        <div class="header-actions">
            <a href="clientes.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
            <a href="editar.php?id=<?php echo $id; ?>" class="btn btn-primary">
                <i class="fas fa-edit"></i> Editar
            </a>
        </div>
    </div>

    <div class="client-details-layout">
        <!-- Informações Principais -->
        <div class="main-info">
            <div class="client-card-full">
                <div class="client-card-header">
                    <div class="client-avatar-large">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="client-title">
                        <h2><?php echo htmlspecialchars($cliente['nome']); ?></h2>
                        <span class="status-badge status-<?php echo $cliente['status']; ?>">
                            <?php echo ucfirst($cliente['status']); ?>
                        </span>
                    </div>
                    <div class="client-actions-header">
                        <button onclick="copyToClipboard('<?php echo htmlspecialchars($cliente['email']); ?>')" class="btn btn-sm btn-outline" title="Copiar email">
                            <i class="fas fa-copy"></i>
                        </button>
                        <?php if ($cliente['telefone']): ?>
                        <a href="tel:<?php echo preg_replace('/\D/', '', $cliente['telefone']); ?>" class="btn btn-sm btn-outline" title="Ligar">
                            <i class="fas fa-phone"></i>
                        </a>
                        <?php endif; ?>
                        <?php if ($cliente['email']): ?>
                        <a href="mailto:<?php echo htmlspecialchars($cliente['email']); ?>" class="btn btn-sm btn-outline" title="Enviar email">
                            <i class="fas fa-envelope"></i>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Dados Pessoais -->
                <div class="info-section">
                    <h3><i class="fas fa-user"></i> Dados Pessoais</h3>
                    <div class="info-grid">
                        <?php if ($cliente['email']): ?>
                        <div class="info-item">
                            <label>Email:</label>
                            <span><?php echo htmlspecialchars($cliente['email']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($cliente['telefone']): ?>
                        <div class="info-item">
                            <label>Telefone:</label>
                            <span><?php echo formatarTelefone($cliente['telefone']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($cliente['celular']): ?>
                        <div class="info-item">
                            <label>Celular:</label>
                            <span><?php echo formatarTelefone($cliente['celular']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($cliente['cpf']): ?>
                        <div class="info-item">
                            <label>CPF:</label>
                            <span><?php echo formatarCPF($cliente['cpf']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($cliente['rg']): ?>
                        <div class="info-item">
                            <label>RG:</label>
                            <span><?php echo htmlspecialchars($cliente['rg']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($cliente['data_nascimento']): ?>
                        <div class="info-item">
                            <label>Data de Nascimento:</label>
                            <span>
                                <?php echo date('d/m/Y', strtotime($cliente['data_nascimento'])); ?>
                                (<?php echo date('Y') - date('Y', strtotime($cliente['data_nascimento'])); ?> anos)
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Endereço -->
                <?php if ($cliente['endereco'] || $cliente['cidade'] || $cliente['cep']): ?>
                <div class="info-section">
                    <h3><i class="fas fa-map-marker-alt"></i> Endereço</h3>
                    <div class="address-display">
                        <?php if ($cliente['endereco']): ?>
                        <p>
                            <?php echo htmlspecialchars($cliente['endereco']); ?>
                            <?php if ($cliente['numero']): ?>
                                , <?php echo htmlspecialchars($cliente['numero']); ?>
                            <?php endif; ?>
                            <?php if ($cliente['complemento']): ?>
                                - <?php echo htmlspecialchars($cliente['complemento']); ?>
                            <?php endif; ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if ($cliente['bairro']): ?>
                        <p><?php echo htmlspecialchars($cliente['bairro']); ?></p>
                        <?php endif; ?>
                        
                        <?php if ($cliente['cidade'] || $cliente['estado']): ?>
                        <p>
                            <?php echo htmlspecialchars($cliente['cidade']); ?>
                            <?php if ($cliente['estado']): ?>
                                /<?php echo htmlspecialchars($cliente['estado']); ?>
                            <?php endif; ?>
                            <?php if ($cliente['cep']): ?>
                                - <?php echo formatarCEP($cliente['cep']); ?>
                            <?php endif; ?>
                        </p>
                        <?php endif; ?>
                        
                        <?php if ($cliente['cidade'] && $cliente['estado']): ?>
                        <div class="map-link">
                            <a href="https://www.google.com/maps/search/<?php echo urlencode($cliente['endereco'] . ', ' . $cliente['cidade'] . ', ' . $cliente['estado']); ?>" target="_blank" class="btn btn-sm btn-outline">
                                <i class="fas fa-map"></i> Ver no Mapa
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Informações Profissionais -->
                <?php if ($cliente['profissao'] || $cliente['empresa'] || $cliente['renda_mensal']): ?>
                <div class="info-section">
                    <h3><i class="fas fa-briefcase"></i> Informações Profissionais</h3>
                    <div class="info-grid">
                        <?php if ($cliente['profissao']): ?>
                        <div class="info-item">
                            <label>Profissão:</label>
                            <span><?php echo htmlspecialchars($cliente['profissao']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($cliente['empresa']): ?>
                        <div class="info-item">
                            <label>Empresa:</label>
                            <span><?php echo htmlspecialchars($cliente['empresa']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($cliente['renda_mensal']): ?>
                        <div class="info-item">
                            <label>Renda Mensal:</label>
                            <span><?php echo formatarMoeda($cliente['renda_mensal']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="info-item">
                            <label>Origem:</label>
                            <span class="origem-badge origem-<?php echo $cliente['origem']; ?>">
                                <?php echo ucfirst($cliente['origem']); ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Observações -->
                <?php if ($cliente['observacoes']): ?>
                <div class="info-section">
                    <h3><i class="fas fa-sticky-note"></i> Observações</h3>
                    <div class="observations">
                        <p><?php echo nl2br(htmlspecialchars($cliente['observacoes'])); ?></p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="sidebar-info">
            <!-- Informações do Sistema -->
            <div class="info-widget">
                <h4><i class="fas fa-info-circle"></i> Informações do Sistema</h4>
                <div class="widget-content">
                    <div class="info-item">
                        <label>Status:</label>
                        <span class="status-badge status-<?php echo $cliente['status']; ?>">
                            <?php echo ucfirst($cliente['status']); ?>
                        </span>
                    </div>
                    
                    <div class="info-item">
                        <label>Cadastrado em:</label>
                        <span><?php echo date('d/m/Y H:i:s', strtotime($cliente['data_cadastro'])); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <label>Última atualização:</label>
                        <span><?php echo date('d/m/Y H:i:s', strtotime($cliente['data_atualizacao'])); ?></span>
                    </div>
                    
                    <?php if ($cliente['usuario_nome']): ?>
                    <div class="info-item">
                        <label>Cadastrado por:</label>
                        <span><?php echo htmlspecialchars($cliente['usuario_nome']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Ações Rápidas -->
            <div class="info-widget">
                <h4><i class="fas fa-bolt"></i> Ações Rápidas</h4>
                <div class="widget-actions">
                    <a href="editar.php?id=<?php echo $id; ?>" class="action-btn">
                        <i class="fas fa-edit"></i>
                        <span>Editar Cliente</span>
                    </a>
                    
                    <button onclick="adicionarInteracao()" class="action-btn">
                        <i class="fas fa-plus"></i>
                        <span>Nova Interação</span>
                    </button>
                    
                    <button onclick="imprimirFicha()" class="action-btn">
                        <i class="fas fa-print"></i>
                        <span>Imprimir Ficha</span>
                    </button>
                    
                    <button onclick="exportarDados()" class="action-btn">
                        <i class="fas fa-download"></i>
                        <span>Exportar Dados</span>
                    </button>
                    
                    <button onclick="confirmarExclusao(<?php echo $id; ?>, '<?php echo htmlspecialchars($cliente['nome']); ?>')" class="action-btn danger">
                        <i class="fas fa-trash"></i>
                        <span>Excluir Cliente</span>
                    </button>
                </div>
            </div>

            <!-- Histórico de Interações -->
            <div class="info-widget">
                <h4><i class="fas fa-history"></i> Últimas Interações</h4>
                <div class="widget-content">
                    <?php if (count($interacoes) > 0): ?>
                    <div class="interactions-list">
                        <?php foreach(array_slice($interacoes, 0, 5) as $interacao): ?>
                        <div class="interaction-item">
                            <div class="interaction-type">
                                <i class="fas fa-<?php echo getInteractionIcon($interacao['tipo']); ?>"></i>
                            </div>
                            <div class="interaction-content">
                                <h5><?php echo ucfirst($interacao['tipo']); ?></h5>
                                <p><?php echo htmlspecialchars(substr($interacao['descricao'], 0, 100)); ?><?php echo strlen($interacao['descricao']) > 100 ? '...' : ''; ?></p>
                                <small>
                                    <?php echo date('d/m/Y H:i', strtotime($interacao['data_interacao'])); ?>
                                    <?php if ($interacao['usuario_nome']): ?>
                                    - por <?php echo htmlspecialchars($interacao['usuario_nome']); ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if (count($interacoes) > 5): ?>
                    <div class="widget-footer">
                        <a href="interacoes.php?cliente_id=<?php echo $id; ?>" class="btn btn-sm btn-outline">
                            Ver Todas (<?php echo count($interacoes); ?>)
                        </a>
                    </div>
                    <?php endif; ?>
                    
                    <?php else: ?>
                    <div class="empty-interactions">
                        <i class="fas fa-comments"></i>
                        <p>Nenhuma interação registrada</p>
                        <button onclick="adicionarInteracao()" class="btn btn-sm btn-primary">
                            <i class="fas fa-plus"></i> Primeira Interação
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Nova Interação -->
<div id="modalInteracao" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus"></i> Nova Interação</h3>
            <button type="button" class="modal-close" onclick="fecharModalInteracao()">&times;</button>
        </div>
        <form id="formInteracao" method="POST" action="salvar_interacao.php">
            <div class="modal-body">
                <input type="hidden" name="cliente_id" value="<?php echo $id; ?>">
                
                <div class="form-group">
                    <label for="tipo">Tipo de Interação:</label>
                    <select name="tipo" id="tipo" class="form-control" required>
                        <option value="">Selecione...</option>
                        <option value="ligacao">Ligação</option>
                        <option value="email">Email</option>
                        <option value="reuniao">Reunião</option>
                        <option value="proposta">Proposta</option>
                        <option value="venda">Venda</option>
                        <option value="outros">Outros</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="descricao">Descrição:</label>
                    <textarea name="descricao" id="descricao" class="form-control" rows="4" required 
                              placeholder="Descreva os detalhes da interação..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="data_interacao">Data/Hora:</label>
                    <input type="datetime-local" name="data_interacao" id="data_interacao" class="form-control" 
                           value="<?php echo date('Y-m-d\TH:i'); ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="fecharModalInteracao()">Cancelar</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Interação
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal de Confirmação de Exclusão -->
<div id="modalExclusao" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Exclusão</h3>
            <button type="button" class="modal-close" onclick="fecharModalExclusao()">&times;</button>
        </div>
        <div class="modal-body">
            <p>Tem certeza que deseja excluir o cliente <strong id="nomeClienteExclusao"></strong>?</p>
            <p class="text-danger">Esta ação não pode ser desfeita!</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="fecharModalExclusao()">Cancelar</button>
            <a href="#" id="linkExclusao" class="btn btn-danger">
                <i class="fas fa-trash"></i> Excluir
            </a>
        </div>
    </div>
</div>

<style>
.client-details-layout {
    display: grid;
    grid-template-columns: 1fr 350px;
    gap: 2rem;
}

.client-card-full {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    overflow: hidden;
}

.client-card-header {
    background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
    color: white;
    padding: 2rem;
    display: flex;
    align-items: center;
    gap: 1.5rem;
}

.client-avatar-large {
    width: 80px;
    height: 80px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
}

.client-title {
    flex: 1;
}

.client-title h2 {
    font-size: 1.8rem;
    margin-bottom: 0.5rem;
    font-weight: 600;
}

.client-actions-header {
    display: flex;
    gap: 0.5rem;
}

.client-actions-header .btn {
    background: rgba(255, 255, 255, 0.2);
    border-color: rgba(255, 255, 255, 0.3);
    color: white;
}

.client-actions-header .btn:hover {
    background: rgba(255, 255, 255, 0.3);
    color: white;
}

.info-section {
    padding: 2rem;
    border-bottom: 1px solid var(--border-color);
}

.info-section:last-child {
    border-bottom: none;
}

.info-section h3 {
    font-size: 1.2rem;
    font-weight: 600;
    color: var(--text-color);
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-section h3 i {
    color: var(--primary-color);
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1rem;
}

.info-item {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.info-item label {
    font-size: 0.85rem;
    font-weight: 500;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.info-item span {
    font-size: 1rem;
    color: var(--text-color);
}

.address-display {
    background: #f8fafc;
    padding: 1.5rem;
    border-radius: 8px;
    border: 1px solid var(--border-color);
}

.address-display p {
    margin-bottom: 0.5rem;
    color: var(--text-color);
}

.map-link {
    margin-top: 1rem;
}

.observations {
    background: #f8fafc;
    padding: 1.5rem;
    border-radius: 8px;
    border-left: 4px solid var(--primary-color);
}

.observations p {
    color: var(--text-color);
    line-height: 1.6;
}

.origem-badge {
    font-size: 0.75rem;
    font-weight: 500;
    padding: 0.25rem 0.75rem;
    border-radius: 20px;
    text-transform: uppercase;
    letter-spacing: 0.025em;
}

.origem-manual {
    background: rgba(107, 114, 128, 0.1);
    color: #6b7280;
}

.origem-website {
    background: rgba(59, 130, 246, 0.1);
    color: var(--info-color);
}

.origem-indicacao {
    background: rgba(16, 185, 129, 0.1);
    color: var(--success-color);
}

.origem-marketing {
    background: rgba(245, 158, 11, 0.1);
    color: var(--warning-color);
}

.origem-telefone {
    background: rgba(139, 92, 246, 0.1);
    color: #8b5cf6;
}

.origem-outros {
    background: rgba(156, 163, 175, 0.1);
    color: #9ca3af;
}

.sidebar-info {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.info-widget {
    background: white;
    border-radius: var(--border-radius);
    box-shadow: var(--box-shadow);
    overflow: hidden;
}

.info-widget h4 {
    background: #f8fafc;
    padding: 1rem 1.5rem;
    margin: 0;
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-color);
    border-bottom: 1px solid var(--border-color);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.info-widget h4 i {
    color: var(--primary-color);
}

.widget-content {
    padding: 1.5rem;
}

.widget-content .info-item {
    margin-bottom: 1rem;
}

.widget-content .info-item:last-child {
    margin-bottom: 0;
}

.widget-actions {
    padding: 0;
}

.action-btn {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    width: 100%;
    padding: 1rem 1.5rem;
    background: none;
    border: none;
    border-bottom: 1px solid var(--border-color);
    color: var(--text-color);
    text-decoration: none;
    transition: var(--transition);
    cursor: pointer;
    font-size: 0.95rem;
}

.action-btn:last-child {
    border-bottom: none;
}

.action-btn:hover {
    background: #f8fafc;
    color: var(--primary-color);
    text-decoration: none;
}

.action-btn.danger:hover {
    background: rgba(239, 68, 68, 0.05);
    color: var(--danger-color);
}

.action-btn i {
    width: 20px;
    text-align: center;
}

.interactions-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.interaction-item {
    display: flex;
    gap: 0.75rem;
    padding: 1rem;
    background: #f8fafc;
    border-radius: 8px;
    border-left: 3px solid var(--primary-color);
}

.interaction-type {
    width: 40px;
    height: 40px;
    background: var(--primary-color);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    flex-shrink: 0;
}

.interaction-content {
    flex: 1;
    min-width: 0;
}

.interaction-content h5 {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--text-color);
    margin-bottom: 0.25rem;
}

.interaction-content p {
    font-size: 0.85rem;
    color: var(--text-muted);
    margin-bottom: 0.25rem;
    line-height: 1.4;
}

.interaction-content small {
    font-size: 0.75rem;
    color: var(--text-muted);
}

.empty-interactions {
    text-align: center;
    padding: 2rem 1rem;
    color: var(--text-muted);
}

.empty-interactions i {
    font-size: 2rem;
    color: var(--border-color);
    margin-bottom: 0.5rem;
}

.widget-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid var(--border-color);
    background: #f8fafc;
    text-align: center;
}

@media (max-width: 768px) {
    .client-details-layout {
        grid-template-columns: 1fr;
    }
    
    .client-card-header {
        flex-direction: column;
        text-align: center;
    }
    
    .client-actions-header {
        justify-content: center;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
function adicionarInteracao() {
    document.getElementById('modalInteracao').style.display = 'block';
    document.getElementById('descricao').focus();
}

function fecharModalInteracao() {
    document.getElementById('modalInteracao').style.display = 'none';
}

function confirmarExclusao(id, nome) {
    document.getElementById('nomeClienteExclusao').textContent = nome;
    document.getElementById('linkExclusao').href = 'deletar.php?id=' + id;
    document.getElementById('modalExclusao').style.display = 'block';
}

function fecharModalExclusao() {
    document.getElementById('modalExclusao').style.display = 'none';
}

function imprimirFicha() {
    window.print();
}

function exportarDados() {
    const clienteId = <?php echo $id; ?>;
    window.location.href = `exportar_cliente.php?id=${clienteId}`;
}

<?php
function getInteractionIcon($tipo) {
    switch($tipo) {
        case 'ligacao': return 'phone';
        case 'email': return 'envelope';
        case 'reuniao': return 'users';
        case 'proposta': return 'file-alt';
        case 'venda': return 'shopping-cart';
        default: return 'comment';
    }
}
?>
</script>

<?php include 'footer.html'; ?>

