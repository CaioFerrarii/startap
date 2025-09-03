
<?php
require_once 'config.php';
verificarLogin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$sucesso = '';
$erro = '';

if ($id <= 0) {
    header("Location: clientes.php");
    exit();
}

// Buscar dados do cliente
try {
    $stmt = $pdo->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->execute([$id]);
    $cliente = $stmt->fetch();
    
    if (!$cliente) {
        setMensagem('Cliente não encontrado.', 'error');
        header("Location: clientes.php");
        exit();
    }
} catch(PDOException $e) {
    $erro = "Erro ao buscar cliente: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Limpar dados de entrada
    $dados = limparDados($_POST);
    
    // Validações básicas
    $erros = [];
    
    if (empty($dados['nome'])) {
        $erros[] = 'Nome é obrigatório.';
    }
    
    if (!empty($dados['email']) && !validarEmail($dados['email'])) {
        $erros[] = 'Email inválido.';
    }
    
    if (!empty($dados['cpf']) && !validarCPF($dados['cpf'])) {
        $erros[] = 'CPF inválido.';
    }
    
    // Verificar se email já existe (exceto o próprio cliente)
    if (!empty($dados['email'])) {
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE email = ? AND id != ?");
        $stmt->execute([$dados['email'], $id]);
        if ($stmt->fetch()) {
            $erros[] = 'Email já cadastrado para outro cliente.';
        }
    }
    
    // Verificar se CPF já existe (exceto o próprio cliente)
    if (!empty($dados['cpf'])) {
        $cpfLimpo = preg_replace('/[^0-9]/', '', $dados['cpf']);
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE cpf = ? AND id != ?");
        $stmt->execute([$cpfLimpo, $id]);
        if ($stmt->fetch()) {
            $erros[] = 'CPF já cadastrado para outro cliente.';
        }
    }
    
    if (empty($erros)) {
        try {
            $sql = "UPDATE clientes SET 
                nome = ?, email = ?, telefone = ?, celular = ?, cpf = ?, rg = ?, 
                endereco = ?, numero = ?, complemento = ?, bairro = ?, cidade = ?, 
                estado = ?, cep = ?, data_nascimento = ?, profissao = ?, empresa = ?, 
                renda_mensal = ?, observacoes = ?, status = ?, origem = ?
                WHERE id = ?";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $dados['nome'],
                $dados['email'] ?: null,
                $dados['telefone'] ?: null,
                $dados['celular'] ?: null,
                !empty($dados['cpf']) ? preg_replace('/[^0-9]/', '', $dados['cpf']) : null,
                $dados['rg'] ?: null,
                $dados['endereco'] ?: null,
                $dados['numero'] ?: null,
                $dados['complemento'] ?: null,
                $dados['bairro'] ?: null,
                $dados['cidade'] ?: null,
                $dados['estado'] ?: null,
                !empty($dados['cep']) ? preg_replace('/[^0-9]/', '', $dados['cep']) : null,
                $dados['data_nascimento'] ?: null,
                $dados['profissao'] ?: null,
                $dados['empresa'] ?: null,
                !empty($dados['renda_mensal']) ? str_replace(['.', ','], ['', '.'], $dados['renda_mensal']) : null,
                $dados['observacoes'] ?: null,
                $dados['status'] ?: 'prospecto',
                $dados['origem'] ?: 'manual',
                $id
            ]);
            
            setMensagem('Cliente atualizado com sucesso!', 'success');
            header("Location: clientes.php");
            exit();
            
        } catch(PDOException $e) {
            $erro = 'Erro ao atualizar cliente: ' . $e->getMessage();
        }
    } else {
        $erro = implode('<br>', $erros);
    }
} else {
    // Preparar dados para exibição
    $dados = $cliente;
    if ($dados['cpf']) {
        $dados['cpf'] = formatarCPF($dados['cpf']);
    }
    if ($dados['telefone']) {
        $dados['telefone'] = formatarTelefone($dados['telefone']);
    }
    if ($dados['celular']) {
        $dados['celular'] = formatarTelefone($dados['celular']);
    }
    if ($dados['cep']) {
        $dados['cep'] = formatarCEP($dados['cep']);
    }
    if ($dados['renda_mensal']) {
        $dados['renda_mensal'] = number_format($dados['renda_mensal'], 2, ',', '.');
    }
}

include 'include/header.php';
?>

<div class="page-content">
<link href="assets/styles.css" rel="stylesheet">

    <div class="page-header">
        <div class="header-content">
            <h1><i class="fas fa-user-edit"></i> Editar Cliente</h1>
            <p>Atualize os dados do cliente: <strong><?php echo htmlspecialchars($cliente['nome']); ?></strong></p>
        </div>
        <div class="header-actions">
            <a href="clientes.php" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
            <a href="ver.php?id=<?php echo $id; ?>" class="btn btn-primary">
                <i class="fas fa-eye"></i> Visualizar
            </a>
        </div>
    </div>

    <div class="form-section">
        <?php if (!empty($sucesso)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <?php echo $sucesso; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($erro)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $erro; ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="client-form" id="clientForm">
            <!-- Dados Pessoais -->
            <div class="form-section-title">
                <h3><i class="fas fa-user"></i> Dados Pessoais</h3>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label for="nome" class="required">Nome Completo</label>
                    <input type="text" name="nome" id="nome" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['nome']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['email'] ?: ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="telefone">Telefone</label>
                    <input type="text" name="telefone" id="telefone" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['telefone'] ?: ''); ?>"
                           placeholder="(11) 3456-7890">
                </div>
                
                <div class="form-group">
                    <label for="celular">Celular</label>
                    <input type="text" name="celular" id="celular" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['celular'] ?: ''); ?>"
                           placeholder="(11) 99999-8888">
                </div>
                
                <div class="form-group">
                    <label for="cpf">CPF</label>
                    <input type="text" name="cpf" id="cpf" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['cpf'] ?: ''); ?>"
                           placeholder="000.000.000-00">
                </div>
                
                <div class="form-group">
                    <label for="rg">RG</label>
                    <input type="text" name="rg" id="rg" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['rg'] ?: ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="data_nascimento">Data de Nascimento</label>
                    <input type="date" name="data_nascimento" id="data_nascimento" class="form-control" 
                           value="<?php echo $dados['data_nascimento'] ?: ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="prospecto" <?php echo ($dados['status'] == 'prospecto') ? 'selected' : ''; ?>>Prospecto</option>
                        <option value="ativo" <?php echo ($dados['status'] == 'ativo') ? 'selected' : ''; ?>>Ativo</option>
                        <option value="inativo" <?php echo ($dados['status'] == 'inativo') ? 'selected' : ''; ?>>Inativo</option>
                    </select>
                </div>
            </div>

            <!-- Endereço -->
            <div class="form-section-title">
                <h3><i class="fas fa-map-marker-alt"></i> Endereço</h3>
            </div>
            
            <div class="form-grid">
                <div class="form-group col-2">
                    <label for="cep">CEP</label>
                    <input type="text" name="cep" id="cep" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['cep'] ?: ''); ?>"
                           placeholder="00000-000">
                </div>
                
                <div class="form-group col-4">
                    <label for="endereco">Endereço</label>
                    <input type="text" name="endereco" id="endereco" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['endereco'] ?: ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="numero">Número</label>
                    <input type="text" name="numero" id="numero" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['numero'] ?: ''); ?>">
                </div>
                
                <div class="form-group col-2">
                    <label for="complemento">Complemento</label>
                    <input type="text" name="complemento" id="complemento" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['complemento'] ?: ''); ?>">
                </div>
                
                <div class="form-group col-2">
                    <label for="bairro">Bairro</label>
                    <input type="text" name="bairro" id="bairro" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['bairro'] ?: ''); ?>">
                </div>
                
                <div class="form-group col-2">
                    <label for="cidade">Cidade</label>
                    <input type="text" name="cidade" id="cidade" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['cidade'] ?: ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="estado">Estado</label>
                    <select name="estado" id="estado" class="form-control">
                        <option value="">Selecione</option>
                        <option value="AC" <?php echo ($dados['estado'] == 'AC') ? 'selected' : ''; ?>>AC</option>
                        <option value="AL" <?php echo ($dados['estado'] == 'AL') ? 'selected' : ''; ?>>AL</option>
                        <option value="AP" <?php echo ($dados['estado'] == 'AP') ? 'selected' : ''; ?>>AP</option>
                        <option value="AM" <?php echo ($dados['estado'] == 'AM') ? 'selected' : ''; ?>>AM</option>
                        <option value="BA" <?php echo ($dados['estado'] == 'BA') ? 'selected' : ''; ?>>BA</option>
                        <option value="CE" <?php echo ($dados['estado'] == 'CE') ? 'selected' : ''; ?>>CE</option>
                        <option value="DF" <?php echo ($dados['estado'] == 'DF') ? 'selected' : ''; ?>>DF</option>
                        <option value="ES" <?php echo ($dados['estado'] == 'ES') ? 'selected' : ''; ?>>ES</option>
                        <option value="GO" <?php echo ($dados['estado'] == 'GO') ? 'selected' : ''; ?>>GO</option>
                        <option value="MA" <?php echo ($dados['estado'] == 'MA') ? 'selected' : ''; ?>>MA</option>
                        <option value="MT" <?php echo ($dados['estado'] == 'MT') ? 'selected' : ''; ?>>MT</option>
                        <option value="MS" <?php echo ($dados['estado'] == 'MS') ? 'selected' : ''; ?>>MS</option>
                        <option value="MG" <?php echo ($dados['estado'] == 'MG') ? 'selected' : ''; ?>>MG</option>
                        <option value="PA" <?php echo ($dados['estado'] == 'PA') ? 'selected' : ''; ?>>PA</option>
                        <option value="PB" <?php echo ($dados['estado'] == 'PB') ? 'selected' : ''; ?>>PB</option>
                        <option value="PR" <?php echo ($dados['estado'] == 'PR') ? 'selected' : ''; ?>>PR</option>
                        <option value="PE" <?php echo ($dados['estado'] == 'PE') ? 'selected' : ''; ?>>PE</option>
                        <option value="PI" <?php echo ($dados['estado'] == 'PI') ? 'selected' : ''; ?>>PI</option>
                        <option value="RJ" <?php echo ($dados['estado'] == 'RJ') ? 'selected' : ''; ?>>RJ</option>
                        <option value="RN" <?php echo ($dados['estado'] == 'RN') ? 'selected' : ''; ?>>RN</option>
                        <option value="RS" <?php echo ($dados['estado'] == 'RS') ? 'selected' : ''; ?>>RS</option>
                        <option value="RO" <?php echo ($dados['estado'] == 'RO') ? 'selected' : ''; ?>>RO</option>
                        <option value="RR" <?php echo ($dados['estado'] == 'RR') ? 'selected' : ''; ?>>RR</option>
                        <option value="SC" <?php echo ($dados['estado'] == 'SC') ? 'selected' : ''; ?>>SC</option>
                        <option value="SP" <?php echo ($dados['estado'] == 'SP') ? 'selected' : ''; ?>>SP</option>
                        <option value="SE" <?php echo ($dados['estado'] == 'SE') ? 'selected' : ''; ?>>SE</option>
                        <option value="TO" <?php echo ($dados['estado'] == 'TO') ? 'selected' : ''; ?>>TO</option>
                    </select>
                </div>
            </div>

            <!-- Informações Profissionais -->
            <div class="form-section-title">
                <h3><i class="fas fa-briefcase"></i> Informações Profissionais</h3>
            </div>
            
            <div class="form-grid">
                <div class="form-group col-2">
                    <label for="profissao">Profissão</label>
                    <input type="text" name="profissao" id="profissao" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['profissao'] ?: ''); ?>">
                </div>
                
                <div class="form-group col-2">
                    <label for="empresa">Empresa</label>
                    <input type="text" name="empresa" id="empresa" class="form-control" 
                           value="<?php echo htmlspecialchars($dados['empresa'] ?: ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="renda_mensal">Renda Mensal</label>
                    <input type="text" name="renda_mensal" id="renda_mensal" class="form-control money" 
                           value="<?php echo $dados['renda_mensal'] ? 'R$ ' . $dados['renda_mensal'] : ''; ?>"
                           placeholder="R$ 0,00">
                </div>
                
                <div class="form-group">
                    <label for="origem">Origem</label>
                    <select name="origem" id="origem" class="form-control">
                        <option value="manual" <?php echo ($dados['origem'] == 'manual') ? 'selected' : ''; ?>>Manual</option>
                        <option value="website" <?php echo ($dados['origem'] == 'website') ? 'selected' : ''; ?>>Website</option>
                        <option value="indicacao" <?php echo ($dados['origem'] == 'indicacao') ? 'selected' : ''; ?>>Indicação</option>
                        <option value="marketing" <?php echo ($dados['origem'] == 'marketing') ? 'selected' : ''; ?>>Marketing</option>
                        <option value="telefone" <?php echo ($dados['origem'] == 'telefone') ? 'selected' : ''; ?>>Telefone</option>
                        <option value="outros" <?php echo ($dados['origem'] == 'outros') ? 'selected' : ''; ?>>Outros</option>
                    </select>
                </div>
            </div>

            <!-- Observações -->
            <div class="form-section-title">
                <h3><i class="fas fa-sticky-note"></i> Observações</h3>
            </div>
            
            <div class="form-group">
                <label for="observacoes">Observações Gerais</label>
                <textarea name="observacoes" id="observacoes" class="form-control" rows="4" 
                          placeholder="Informações adicionais sobre o cliente..."><?php echo htmlspecialchars($dados['observacoes'] ?: ''); ?></textarea>
            </div>

            <!-- Informações do Sistema -->
            <div class="form-section-title">
                <h3><i class="fas fa-info-circle"></i> Informações do Sistema</h3>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label>Data de Cadastro</label>
                    <input type="text" class="form-control" 
                           value="<?php echo date('d/m/Y H:i:s', strtotime($cliente['data_cadastro'])); ?>" readonly>
                </div>
                
                <div class="form-group">
                    <label>Última Atualização</label>
                    <input type="text" class="form-control" 
                           value="<?php echo date('d/m/Y H:i:s', strtotime($cliente['data_atualizacao'])); ?>" readonly>
                </div>
            </div>

            <!-- Botões -->
            <div class="form-actions">
                <a href="clientes.php" class="btn btn-outline">
                    <i class="fas fa-times"></i> Cancelar
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Salvar Alterações
                </button>
                <a href="deletar.php?id=<?php echo $id; ?>" class="btn btn-danger" 
                   onclick="return confirm('Tem certeza que deseja excluir este cliente?')">
                    <i class="fas fa-trash"></i> Excluir Cliente
                </a>
            </div>
        </form>
    </div>
</div>

<script>
// Máscaras para campos
document.addEventListener('DOMContentLoaded', function() {
    // Máscara para telefone
    const telefoneInputs = document.querySelectorAll('#telefone, #celular');
    telefoneInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 11) {
                if (value.length <= 10) {
                    value = value.replace(/(\d{2})(\d{4})(\d{4})/, '($1) $2-$3');
                } else {
                    value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
                }
            }
            e.target.value = value;
        });
    });

    // Máscara para CPF
    document.getElementById('cpf').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        value = value.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
        e.target.value = value;
    });

    // Máscara para CEP
    document.getElementById('cep').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        value = value.replace(/(\d{5})(\d{3})/, '$1-$2');
        e.target.value = value;
    });

    // Máscara para dinheiro
    const moneyInput = document.getElementById('renda_mensal');
    if (moneyInput) {
        moneyInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            value = (value/100).toLocaleString('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            });
            e.target.value = value;
        });
    }

    // Busca CEP automaticamente
    document.getElementById('cep').addEventListener('blur', function() {
        const cep = this.value.replace(/\D/g, '');
        if (cep.length === 8) {
            fetch(`https://viacep.com.br/ws/${cep}/json/`)
                .then(response => response.json())
                .then(data => {
                    if (!data.erro) {
                        document.getElementById('endereco').value = data.logradouro || '';
                        document.getElementById('bairro').value = data.bairro || '';
                        document.getElementById('cidade').value = data.localidade || '';
                        document.getElementById('estado').value = data.uf || '';
                    }
                })
                .catch(error => console.log('Erro ao buscar CEP:', error));
        }
    });
});
</script>

<?php include 'footer.html'; ?>

