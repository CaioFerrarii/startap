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
    $stmt = $pdo->prepare("SELECT nome FROM clientes WHERE id = ?");
    $stmt->execute([$id]);
    $cliente = $stmt->fetch();
    
    if (!$cliente) {
        setMensagem('Cliente não encontrado.', 'error');
        header("Location: clientes.php");
        exit();
    }
} catch(PDOException $e) {
    setMensagem('Erro ao buscar cliente.', 'error');
    header("Location: clientes.php");
    exit();
}

// Confirmar exclusão
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirmar'])) {
    try {
        // Iniciar transação
        $pdo->beginTransaction();
        
        // Deletar interações do cliente primeiro (chave estrangeira)
        $stmt = $pdo->prepare("DELETE FROM interacoes WHERE cliente_id = ?");
        $stmt->execute([$id]);
        
        // Deletar cliente
        $stmt = $pdo->prepare("DELETE FROM clientes WHERE id = ?");
        $stmt->execute([$id]);
        
        // Confirmar transação
        $pdo->commit();
        
        setMensagem('Cliente excluído com sucesso!', 'success');
        header("Location: clientes.php");
        exit();
        
    } catch(PDOException $e) {
        // Reverter transação
        $pdo->rollback();
        setMensagem('Erro ao excluir cliente: ' . $e->getMessage(), 'error');
    }
}

include 'include/header.php';
?>
<link href="assets/styles.css" rel="stylesheet">
<div class="page-content">
    <div class="page-header">
        <div class="header-content">
            <h1><i class="fas fa-user-times"></i> Excluir Cliente</h1>
            <p>Confirme a exclusão do cliente</p>
        </div>
        <div class="header-actions">
            <a href="clientes.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>

    <div class="delete-section">
        <div class="delete-card">
            <div class="delete-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            
            <div class="delete-content">
                <h2>Confirmar Exclusão</h2>
                <p>Tem certeza que deseja excluir o cliente:</p>
                <p class="client-name"><?php echo htmlspecialchars($cliente['nome']); ?></p>
                
                <div class="warning-box">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>Atenção:</strong>
                        <ul>
                            <li>Esta ação não pode ser desfeita</li>
                            <li>Todas as interações do cliente serão excluídas</li>
                            <li>Os dados serão removidos permanentemente do sistema</li>
                        </ul>
                    </div>
                </div>
                
                <form method="POST" class="delete-form">
                    <div class="delete-actions">
                        <a href="clientes.php" class="btn btn-outline btn-lg">
                            <i class="fas fa-times"></i> Cancelar
                        </a>
                        <button type="submit" name="confirmar" class="btn btn-danger btn-lg">
                            <i class="fas fa-trash"></i> Confirmar Exclusão
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.delete-section {
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 60vh;
    padding: 2rem;
}

.delete-card {
    background: white;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    padding: 3rem;
    text-align: center;
    max-width: 500px;
    width: 100%;
}

.delete-icon {
    font-size: 4rem;
    color: #dc3545;
    margin-bottom: 2rem;
}

.delete-content h2 {
    color: #333;
    margin-bottom: 1rem;
    font-size: 1.8rem;
}

.delete-content p {
    color: #666;
    margin-bottom: 1rem;
    font-size: 1.1rem;
}

.client-name {
    font-size: 1.3rem;
    font-weight: 600;
    color: #dc3545;
    background: #f8d7da;
    padding: 1rem;
    border-radius: 8px;
    border: 1px solid #f5c6cb;
    margin: 1.5rem 0;
}

.warning-box {
    background: #fff3cd;
    border: 1px solid #ffeaa7;
    border-radius: 8px;
    padding: 1.5rem;
    margin: 1.5rem 0;
    text-align: left;
    display: flex;
    gap: 1rem;
    align-items: flex-start;
}

.warning-box i {
    color: #856404;
    font-size: 1.2rem;
    margin-top: 2px;
}

.warning-box strong {
    color: #856404;
    display: block;
    margin-bottom: 0.5rem;
}

.warning-box ul {
    margin: 0;
    padding-left: 1rem;
    color: #856404;
}

.warning-box li {
    margin-bottom: 0.25rem;
}

.delete-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
}

.btn-lg {
    padding: 0.75rem 2rem;
    font-size: 1.1rem;
}

@media (max-width: 480px) {
    .delete-card {
        padding: 2rem 1.5rem;
    }
    
    .delete-actions {
        flex-direction: column;
    }
    
    .delete-actions .btn {
        width: 100%;
    }
}
</style>

<?php include 'footer.html'; ?>

