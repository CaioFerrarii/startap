<?php
require_once 'config.php';
verificarLogin();

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: clientes.php");
    exit();
}

$cliente_id = (int)$_POST['cliente_id'];
$tipo = limparDados($_POST['tipo']);
$descricao = limparDados($_POST['descricao']);
$data_interacao = $_POST['data_interacao'] ?: date('Y-m-d H:i:s');

// Validações
$erros = [];

if ($cliente_id <= 0) {
    $erros[] = 'Cliente inválido.';
}

if (empty($tipo)) {
    $erros[] = 'Tipo de interação é obrigatório.';
}

if (empty($descricao)) {
    $erros[] = 'Descrição é obrigatória.';
}

// Verificar se cliente existe
if ($cliente_id > 0) {
    $stmt = $pdo->prepare("SELECT id FROM clientes WHERE id = ?");
    $stmt->execute([$cliente_id]);
    if (!$stmt->fetch()) {
        $erros[] = 'Cliente não encontrado.';
    }
}

if (empty($erros)) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO interacoes (cliente_id, usuario_id, tipo, descricao, data_interacao) 
            VALUES (?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $cliente_id,
            $_SESSION['usuario_id'],
            $tipo,
            $descricao,
            $data_interacao
        ]);
        
        setMensagem('Interação registrada com sucesso!', 'success');
        
    } catch(PDOException $e) {
        setMensagem('Erro ao registrar interação: ' . $e->getMessage(), 'error');
    }
} else {
    setMensagem(implode('<br>', $erros), 'error');
}

header("Location: ver.php?id=" . $cliente_id);
exit();
?>
