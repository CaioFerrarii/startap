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

// Determinar formato de exportação
$formato = isset($_GET['formato']) ? $_GET['formato'] : 'pdf';

switch ($formato) {
    case 'json':
        exportarJSON($cliente, $interacoes);
        break;
    case 'csv':
        exportarCSV($cliente, $interacoes);
        break;
    case 'txt':
        exportarTXT($cliente, $interacoes);
        break;
    default:
        exportarPDF($cliente, $interacoes);
        break;
}

function exportarJSON($cliente, $interacoes) {
    $dados = [
        'cliente' => $cliente,
        'interacoes' => $interacoes,
        'data_exportacao' => date('Y-m-d H:i:s')
    ];
    
    header('Content-Type: application/json');
    header('Content-Disposition: attachment; filename="cliente_' . $cliente['id'] . '_' . date('Y-m-d') . '.json"');
    
    echo json_encode($dados, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit();
}

function exportarCSV($cliente, $interacoes) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="cliente_' . $cliente['id'] . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // BOM para UTF-8
    fputs($output, "\xEF\xBB\xBF");
    
    // Cabeçalhos dos dados do cliente
    fputcsv($output, ['DADOS DO CLIENTE'], ';');
    fputcsv($output, ['Campo', 'Valor'], ';');
    
    // Dados do cliente
    $campos = [
        'ID' => $cliente['id'],
        'Nome' => $cliente['nome'],
        'Email' => $cliente['email'],
        'Telefone' => formatarTelefone($cliente['telefone']),
        'Celular' => formatarTelefone($cliente['celular']),
        'CPF' => formatarCPF($cliente['cpf']),
        'RG' => $cliente['rg'],
        'Data Nascimento' => $cliente['data_nascimento'] ? date('d/m/Y', strtotime($cliente['data_nascimento'])) : '',
        'Endereço' => $cliente['endereco'],
        'Número' => $cliente['numero'],
        'Complemento' => $cliente['complemento'],
        'Bairro' => $cliente['bairro'],
        'Cidade' => $cliente['cidade'],
        'Estado' => $cliente['estado'],
        'CEP' => formatarCEP($cliente['cep']),
        'Profissão' => $cliente['profissao'],
        'Empresa' => $cliente['empresa'],
        'Renda Mensal' => $cliente['renda_mensal'] ? formatarMoeda($cliente['renda_mensal']) : '',
        'Status' => ucfirst($cliente['status']),
        'Origem' => ucfirst($cliente['origem']),
        'Observações' => $cliente['observacoes'],
        'Data Cadastro' => date('d/m/Y H:i:s', strtotime($cliente['data_cadastro'])),
        'Data Atualização' => date('d/m/Y H:i:s', strtotime($cliente['data_atualizacao']))
    ];
    
    foreach ($campos as $campo => $valor) {
        if (!empty($valor)) {
            fputcsv($output, [$campo, $valor], ';');
        }
    }
    
    // Linha em branco
    fputcsv($output, [''], ';');
    
    // Cabeçalhos das interações
    fputcsv($output, ['HISTÓRICO DE INTERAÇÕES'], ';');
    fputcsv($output, ['Data/Hora', 'Tipo', 'Descrição', 'Usuário'], ';');
    
    // Dados das interações
    foreach ($interacoes as $interacao) {
        fputcsv($output, [
            date('d/m/Y H:i:s', strtotime($interacao['data_interacao'])),
            ucfirst($interacao['tipo']),
            $interacao['descricao'],
            $interacao['usuario_nome']
        ], ';');
    }
    
    fclose($output);
    exit();
}

function exportarTXT($cliente, $interacoes) {
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="cliente_' . $cliente['id'] . '_' . date('Y-m-d') . '.txt"');
    
    $output = "==============================================\n";
    $output .= "           FICHA DO CLIENTE\n";
    $output .= "==============================================\n\n";
    
    $output .= "DADOS PESSOAIS:\n";
    $output .= "Nome: " . $cliente['nome'] . "\n";
    if ($cliente['email']) $output .= "Email: " . $cliente['email'] . "\n";
    if ($cliente['telefone']) $output .= "Telefone: " . formatarTelefone($cliente['telefone']) . "\n";
    if ($cliente['celular']) $output .= "Celular: " . formatarTelefone($cliente['celular']) . "\n";
    if ($cliente['cpf']) $output .= "CPF: " . formatarCPF($cliente['cpf']) . "\n";
    if ($cliente['rg']) $output .= "RG: " . $cliente['rg'] . "\n";
    if ($cliente['data_nascimento']) $output .= "Data Nascimento: " . date('d/m/Y', strtotime($cliente['data_nascimento'])) . "\n";
    
    $output .= "\nENDEREÇO:\n";
    if ($cliente['endereco']) {
        $output .= $cliente['endereco'];
        if ($cliente['numero']) $output .= ", " . $cliente['numero'];
        if ($cliente['complemento']) $output .= " - " . $cliente['complemento'];
        $output .= "\n";
    }
    if ($cliente['bairro']) $output .= $cliente['bairro'] . "\n";
    if ($cliente['cidade'] || $cliente['estado']) {
        $output .= $cliente['cidade'];
        if ($cliente['estado']) $output .= "/" . $cliente['estado'];
        if ($cliente['cep']) $output .= " - " . formatarCEP($cliente['cep']);
        $output .= "\n";
    }
    
    $output .= "\nINFORMAÇÕES PROFISSIONAIS:\n";
    if ($cliente['profissao']) $output .= "Profissão: " . $cliente['profissao'] . "\n";
    if ($cliente['empresa']) $output .= "Empresa: " . $cliente['empresa'] . "\n";
    if ($cliente['renda_mensal']) $output .= "Renda Mensal: " . formatarMoeda($cliente['renda_mensal']) . "\n";
    
    $output .= "\nINFORMAÇÕES DO SISTEMA:\n";
    $output .= "Status: " . ucfirst($cliente['status']) . "\n";
    $output .= "Origem: " . ucfirst($cliente['origem']) . "\n";
    $output .= "Data Cadastro: " . date('d/m/Y H:i:s', strtotime($cliente['data_cadastro'])) . "\n";
    $output .= "Última Atualização: " . date('d/m/Y H:i:s', strtotime($cliente['data_atualizacao'])) . "\n";
    
    if ($cliente['observacoes']) {
        $output .= "\nOBSERVAÇÕES:\n";
        $output .= $cliente['observacoes'] . "\n";
    }
    
    if (count($interacoes) > 0) {
        $output .= "\n==============================================\n";
        $output .= "         HISTÓRICO DE INTERAÇÕES\n";
        $output .= "==============================================\n\n";
        
        foreach ($interacoes as $interacao) {
            $output .= "Data/Hora: " . date('d/m/Y H:i:s', strtotime($interacao['data_interacao'])) . "\n";
            $output .= "Tipo: " . ucfirst($interacao['tipo']) . "\n";
            $output .= "Descrição: " . $interacao['descricao'] . "\n";
            if ($interacao['usuario_nome']) {
                $output .= "Usuário: " . $interacao['usuario_nome'] . "\n";
            }
            $output .= "----------------------------------------------\n\n";
        }
    }
    
    $output .= "\nRelatório gerado em: " . date('d/m/Y H:i:s') . "\n";
    $output .= "Sistema: " . SITE_NAME . "\n";
    
    echo $output;
    exit();
}

function exportarPDF($cliente, $interacoes) {
    // Para uma implementação completa de PDF, você precisaria de uma biblioteca como TCPDF ou MPDF
    // Aqui vou criar uma versão HTML que pode ser convertida para PDF pelo navegador
    
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <title>Ficha do Cliente - <?php echo htmlspecialchars($cliente['nome']); ?></title>
        <style>
            body {
                font-family: Arial, sans-serif;
                font-size: 12px;
                line-height: 1.4;
                color: #333;
                max-width: 800px;
                margin: 0 auto;
                padding: 20px;
            }
            .header {
                text-align: center;
                border-bottom: 2px solid #4f46e5;
                padding-bottom: 20px;
                margin-bottom: 30px;
            }
            .header h1 {
                color: #4f46e5;
                font-size: 24px;
                margin: 0;
            }
            .section {
                margin-bottom: 25px;
            }
            .section-title {
                background: #4f46e5;
                color: white;
                padding: 8px 15px;
                font-weight: bold;
                font-size: 14px;
            }
            .section-content {
                border: 1px solid #ddd;
                padding: 15px;
            }
            .info-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 15px;
            }
            .info-item {
                margin-bottom: 8px;
            }
            .info-label {
                font-weight: bold;
                color: #666;
                font-size: 11px;
                text-transform: uppercase;
            }
            .info-value {
                margin-top: 2px;
            }
            .status-badge {
                display: inline-block;
                padding: 4px 8px;
                border-radius: 12px;
                font-size: 10px;
                font-weight: bold;
                text-transform: uppercase;
            }
            .status-ativo { background: #d1fae5; color: #065f46; }
            .status-inativo { background: #fee2e2; color: #991b1b; }
            .status-prospecto { background: #fef3c7; color: #92400e; }
            .interactions {
                margin-top: 20px;
            }
            .interaction {
                border-bottom: 1px solid #eee;
                padding: 10px 0;
            }
            .interaction:last-child {
                border-bottom: none;
            }
            .interaction-header {
                font-weight: bold;
                color: #4f46e5;
                margin-bottom: 5px;
            }
            .interaction-meta {
                font-size: 10px;
                color: #666;
                margin-bottom: 5px;
            }
            .footer {
                text-align: center;
                margin-top: 40px;
                padding-top: 20px;
                border-top: 1px solid #ddd;
                font-size: 10px;
                color: #666;
            }
            @media print {
                body { font-size: 11px; }
                .section { page-break-inside: avoid; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>FICHA DO CLIENTE</h1>
            <p><?php echo htmlspecialchars($cliente['nome']); ?></p>
        </div>

        <div class="section">
            <div class="section-title">DADOS PESSOAIS</div>
            <div class="section-content">
                <div class="info-grid">
                    <div>
                        <div class="info-item">
                            <div class="info-label">Nome Completo</div>
                            <div class="info-value"><?php echo htmlspecialchars($cliente['nome']); ?></div>
                        </div>
                        <?php if ($cliente['email']): ?>
                        <div class="info-item">
                            <div class="info-label">Email</div>
                            <div class="info-value"><?php echo htmlspecialchars($cliente['email']); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($cliente['telefone']): ?>
                        <div class="info-item">
                            <div class="info-label">Telefone</div>
                            <div class="info-value"><?php echo formatarTelefone($cliente['telefone']); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($cliente['celular']): ?>
                        <div class="info-item">
                            <div class="info-label">Celular</div>
                            <div class="info-value"><?php echo formatarTelefone($cliente['celular']); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?php if ($cliente['cpf']): ?>
                        <div class="info-item">
                            <div class="info-label">CPF</div>
                            <div class="info-value"><?php echo formatarCPF($cliente['cpf']); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($cliente['rg']): ?>
                        <div class="info-item">
                            <div class="info-label">RG</div>
                            <div class="info-value"><?php echo htmlspecialchars($cliente['rg']); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($cliente['data_nascimento']): ?>
                        <div class="info-item">
                            <div class="info-label">Data de Nascimento</div>
                            <div class="info-value"><?php echo date('d/m/Y', strtotime($cliente['data_nascimento'])); ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="info-item">
                            <div class="info-label">Status</div>
                            <div class="info-value">
                                <span class="status-badge status-<?php echo $cliente['status']; ?>">
                                    <?php echo ucfirst($cliente['status']); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($cliente['endereco'] || $cliente['cidade'] || $cliente['cep']): ?>
        <div class="section">
            <div class="section-title">ENDEREÇO</div>
            <div class="section-content">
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
            </div>
        </div>
        <?php endif; ?>

        <?php if ($cliente['profissao'] || $cliente['empresa'] || $cliente['renda_mensal']): ?>
        <div class="section">
            <div class="section-title">INFORMAÇÕES PROFISSIONAIS</div>
            <div class="section-content">
                <div class="info-grid">
                    <div>
                        <?php if ($cliente['profissao']): ?>
                        <div class="info-item">
                            <div class="info-label">Profissão</div>
                            <div class="info-value"><?php echo htmlspecialchars($cliente['profissao']); ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($cliente['empresa']): ?>
                        <div class="info-item">
                            <div class="info-label">Empresa</div>
                            <div class="info-value"><?php echo htmlspecialchars($cliente['empresa']); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <?php if ($cliente['renda_mensal']): ?>
                        <div class="info-item">
                            <div class="info-label">Renda Mensal</div>
                            <div class="info-value"><?php echo formatarMoeda($cliente['renda_mensal']); ?></div>
                        </div>
                        <?php endif; ?>
                        <div class="info-item">
                            <div class="info-label">Origem</div>
                            <div class="info-value"><?php echo ucfirst($cliente['origem']); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($cliente['observacoes']): ?>
        <div class="section">
            <div class="section-title">OBSERVAÇÕES</div>
            <div class="section-content">
                <p><?php echo nl2br(htmlspecialchars($cliente['observacoes'])); ?></p>
            </div>
        </div>
        <?php endif; ?>

        <?php if (count($interacoes) > 0): ?>
        <div class="section">
            <div class="section-title">HISTÓRICO DE INTERAÇÕES</div>
            <div class="section-content">
                <div class="interactions">
                    <?php foreach($interacoes as $interacao): ?>
                    <div class="interaction">
                        <div class="interaction-header">
                            <?php echo ucfirst($interacao['tipo']); ?>
                        </div>
                        <div class="interaction-meta">
                            <?php echo date('d/m/Y H:i:s', strtotime($interacao['data_interacao'])); ?>
                            <?php if ($interacao['usuario_nome']): ?>
                            - por <?php echo htmlspecialchars($interacao['usuario_nome']); ?>
                            <?php endif; ?>
                        </div>
                        <div><?php echo nl2br(htmlspecialchars($interacao['descricao'])); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="section">
            <div class="section-title">INFORMAÇÕES DO SISTEMA</div>
            <div class="section-content">
                <div class="info-grid">
                    <div>
                        <div class="info-item">
                            <div class="info-label">Data de Cadastro</div>
                            <div class="info-value"><?php echo date('d/m/Y H:i:s', strtotime($cliente['data_cadastro'])); ?></div>
                        </div>
                    </div>
                    <div>
                        <div class="info-item">
                            <div class="info-label">Última Atualização</div>
                            <div class="info-value"><?php echo date('d/m/Y H:i:s', strtotime($cliente['data_atualizacao'])); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="footer">
            <p>Relatório gerado em <?php echo date('d/m/Y H:i:s'); ?></p>
            <p><?php echo SITE_NAME; ?></p>
        </div>

        <script>
            // Auto print quando carregar (opcional)
            // window.onload = function() { window.print(); };
        </script>
    </body>
    </html>
    <?php
    
    $html = ob_get_clean();
    
    header('Content-Type: text/html; charset=utf-8');
    header('Content-Disposition: inline; filename="cliente_' . $cliente['id'] . '_' . date('Y-m-d') . '.html"');
    
    echo $html;
    exit();
}
?>

