<?php
require_once 'config.php';
verificarLogin();

$sucesso = '';
$erro = '';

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
    
    // Verificar se email já existe
    if (!empty($dados['email'])) {
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE email = ?");
        $stmt->execute([$dados['email']]);
        if ($stmt->fetch()) {
            $erros[] = 'Email já cadastrado.';
        }
    }
    
    // Verificar se CPF já existe
    if (!empty($dados['cpf'])) {
        $cpfLimpo = preg_replace('/[^0-9]/', '', $dados['cpf']);
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE cpf = ?");
        $stmt->execute([$cpfLimpo]);
        if ($stmt->fetch()) {
            $erros[] = 'CPF já cadastrado.';
        }
    }
    
    if (empty($erros)) {
        try {
            $sql = "INSERT INTO clientes (
                nome, email, telefone, celular, cpf, rg, endereco, numero, complemento, 
                bairro, cidade, estado, cep, data_nascimento, profissao, empresa, 
                renda_mensal, observacoes, status, origem, usuario_cadastro
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
            )";
            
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
                $_SESSION['usuario_id']
            ]);
            
            $clienteId = $pdo->lastInsertId();
            setMensagem('Cliente cadastrado com sucesso!', 'success');
            header("Location: clientes.php");
            exit();
            
        } catch(PDOException $e) {
            $erro = 'Erro ao cadastrar cliente: ' . $e->getMessage();
        }
    } else {
        $erro = implode('<br>', $erros);
    }
}

include 'include/header.php';
?>

<div class="page-content">
<link rel="stylesheet" href="assets/styles.css">

    <div class="page-header">
        <div class="header-content">
            <h1><i class="fas fa-user-plus"></i> Cadastrar Cliente</h1>
            <p>Preencha os dados do novo cliente</p>
        </div>
        <div class="header-actions">
            <a href="clientes.php" class="btn btn-outline">
                
                <i class="fas fa-arrow-left"></i> Voltar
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
                           value="<?php echo isset($dados['nome']) ? htmlspecialchars($dados['nome']) : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" class="form-control" 
                           value="<?php echo isset($dados['email']) ? htmlspecialchars($dados['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="telefone">Telefone</label>
                    <input type="text" name="telefone" id="telefone" class="form-control" 
                           value="<?php echo isset($dados['telefone']) ? htmlspecialchars($dados['telefone']) : ''; ?>"
                           placeholder="(11) 3456-7890">
                </div>
                
                <div class="form-group">
                    <label for="celular">Celular</label>
                    <input type="text" name="celular" id="celular" class="form-control" 
                           value="<?php echo isset($dados['celular']) ? htmlspecialchars($dados['celular']) : ''; ?>"
                           placeholder="(11) 99999-8888">
                </div>
                
                <div class="form-group">
                    <label for="cpf">CPF</label>
                    <input type="text" name="cpf" id="cpf" class="form-control" 
                           value="<?php echo isset($dados['cpf']) ? htmlspecialchars($dados['cpf']) : ''; ?>"
                           placeholder="000.000.000-00">
                </div>
                
                <div class="form-group">
                    <label for="rg">RG</label>
                    <input type="text" name="rg" id="rg" class="form-control" 
                           value="<?php echo isset($dados['rg']) ? htmlspecialchars($dados['rg']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="data_nascimento">Data de Nascimento</label>
                    <input type="date" name="data_nascimento" id="data_nascimento" class="form-control" 
                           value="<?php echo isset($dados['data_nascimento']) ? htmlspecialchars($dados['data_nascimento']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select name="status" id="status" class="form-control">
                        <option value="prospecto" <?php echo (!isset($dados['status']) || $dados['status'] == 'prospecto') ? 'selected' : ''; ?>>Prospecto</option>
                        <option value="ativo" <?php echo (isset($dados['status']) && $dados['status'] == 'ativo') ? 'selected' : ''; ?>>Ativo</option>
                        <option value="inativo" <?php echo (isset($dados['status']) && $dados['status'] == 'inativo') ? 'selected' : ''; ?>>Inativo</option>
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
                           value="<?php echo isset($dados['cep']) ? htmlspecialchars($dados['cep']) : ''; ?>"
                           placeholder="00000-000">
                </div>
                
                <div class="form-group col-4">
                    <label for="endereco">Endereço</label>
                    <input type="text" name="endereco" id="endereco" class="form-control" 
                           value="<?php echo isset($dados['endereco']) ? htmlspecialchars($dados['endereco']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="numero">Número</label>
                    <input type="text" name="numero" id="numero" class="form-control" 
                           value="<?php echo isset($dados['numero']) ? htmlspecialchars($dados['numero']) : ''; ?>">
                </div>
                
                <div class="form-group col-2">
                    <label for="complemento">Complemento</label>
                    <input type="text" name="complemento" id="complemento" class="form-control" 
                           value="<?php echo isset($dados['complemento']) ? htmlspecialchars($dados['complemento']) : ''; ?>">
                </div>
                
                <div class="form-group col-2">
                    <label for="bairro">Bairro</label>
                    <input type="text" name="bairro" id="bairro" class="form-control" 
                           value="<?php echo isset($dados['bairro']) ? htmlspecialchars($dados['bairro']) : ''; ?>">
                </div>
                
                <div class="form-group col-2">
                    <label for="cidade">Cidade</label>
                    <input type="text" name="cidade" id="cidade" class="form-control" 
                           value="<?php echo isset($dados['cidade']) ? htmlspecialchars($dados['cidade']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="estado">Estado</label>
                    <select name="estado" id="estado" class="form-control">
                        <option value="">Selecione</option>
                        <option value="AC" <?php echo (isset($dados['estado']) && $dados['estado'] == 'AC') ? 'selected' : ''; ?>>AC</option>
                        <option value="AL" <?php echo (isset($dados['estado']) && $dados['estado'] == 'AL') ? 'selected' : ''; ?>>AL</option>
                        <option value="AP" <?php echo (isset($dados['estado']) && $dados['estado'] == 'AP') ? 'selected' : ''; ?>>AP</option>
                        <option value="AM" <?php echo (isset($dados['estado']) && $dados['estado'] == 'AM') ? 'selected' : ''; ?>>AM</option>
                        <option value="BA" <?php echo (isset($dados['estado']) && $dados['estado'] == 'BA') ? 'selected' : ''; ?>>BA</option>
                        <option value="CE" <?php echo (isset($dados['estado']) && $dados['estado'] == 'CE') ? 'selected' : ''; ?>>CE</option>
                        <option value="DF" <?php echo (isset($dados['estado']) && $dados['estado'] == 'DF') ? 'selected' : ''; ?>>DF</option>
                        <option value="ES" <?php echo (isset($dados['estado']) && $dados['estado'] == 'ES') ? 'selected' : ''; ?>>ES</option>
                        <option value="GO" <?php echo (isset($dados['estado']) && $dados['estado'] == 'GO') ? 'selected' : ''; ?>>GO</option>
                        <option value="MA" <?php echo (isset($dados['estado']) && $dados['estado'] == 'MA') ? 'selected' : ''; ?>>MA</option>
                        <option value="MT" <?php echo (isset($dados['estado']) && $dados['estado'] == 'MT') ? 'selected' : ''; ?>>MT</option>
                        <option value="MS" <?php echo (isset($dados['estado']) && $dados['estado'] == 'MS') ? 'selected' : ''; ?>>MS</option>
                        <option value="MG" <?php echo (isset($dados['estado']) && $dados['estado'] == 'MG') ? 'selected' : ''; ?>>MG</option>
                        <option value="PA" <?php echo (isset($dados['estado']) && $dados['estado'] == 'PA') ? 'selected' : ''; ?>>PA</option>
                        <option value="PB" <?php echo (isset($dados['estado']) && $dados['estado'] == 'PB') ? 'selected' : ''; ?>>PB</option>
                        <option value="PR" <?php echo (isset($dados['estado']) && $dados['estado'] == 'PR') ? 'selected' : ''; ?>>PR</option>
                        <option value="PE" <?php echo (isset($dados['estado']) && $dados['estado'] == 'PE') ? 'selected' : ''; ?>>PE</option>
                        <option value="PI" <?php echo (isset($dados['estado']) && $dados['estado'] == 'PI') ? 'selected' : ''; ?>>PI</option>
                        <option value="RJ" <?php echo (isset($dados['estado']) && $dados['estado'] == 'RJ') ? 'selected' : ''; ?>>RJ</option>
                        <option value="RN" <?php echo (isset($dados['estado']) && $dados['estado'] == 'RN') ? 'selected' : ''; ?>>RN</option>
                        <option value="RS" <?php echo (isset($dados['estado']) && $dados['estado'] == 'RS') ? 'selected' : ''; ?>>RS</option>
                        <option value="RO" <?php echo (isset($dados['estado']) && $dados['estado'] == 'RO') ? 'selected' : ''; ?>>RO</option>
                        <option value="RR" <?php echo (isset($dados['estado']) && $dados['estado'] == 'RR') ? 'selected' : ''; ?>>RR</option>
                        <option value="SC" <?php echo (isset($dados['estado']) && $dados['estado'] == 'SC') ? 'selected' : ''; ?>>SC</option>
                        <option value="SP" <?php echo (isset($dados['estado']) && $dados['estado'] == 'SP') ? 'selected' : ''; ?>>SP</option>
                        <option value="SE" <?php echo (isset($dados['estado']) && $dados['estado'] == 'SE') ? 'selected' : ''; ?>>SE</option>
                        <option value="TO" <?php echo (isset($dados['estado']) && $dados['estado'] == 'TO') ? 'selected' : ''; ?>>TO</option>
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
                           value="<?php echo isset($dados['profissao']) ? htmlspecialchars($dados['profissao']) : ''; ?>">
                </div>
                
                <div class="form-group col-2">
                    <label for="empresa">Empresa</label>
                    <input type="text" name="empresa" id="empresa" class="form-control" 
                           value="<?php echo isset($dados['empresa']) ? htmlspecialchars($dados['empresa']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="renda_mensal">Renda Mensal</label>
                    <input type="text" name="renda_mensal" id="renda_mensal" class="form-control money" 
                           value="<?php echo isset($dados['renda_mensal']) ? htmlspecialchars($dados['renda_mensal']) : ''; ?>"
                           placeholder="R$ 0,00">
                </div>
                
                <div class="form-group">
                    <label for="origem">Origem</label>
                    <select name="origem" id="origem" class="form-control">
                        <option value="manual" <?php echo (!isset($dados['origem']) || $dados['origem'] == 'manual') ? 'selected' : ''; ?>>Manual</option>
                        <option value="website" <?php echo (isset($dados['origem']) && $dados['origem'] == 'website') ? 'selected' : ''; ?>>Website</option>
                        <option value="indicacao" <?php echo (isset($dados['origem']) && $dados['origem'] == 'indicacao') ? 'selected' : ''; ?>>Indicação</option>
                        <option value="marketing" <?php echo (isset($dados['origem']) && $dados['origem'] == 'marketing') ? 'selected' : ''; ?>>Marketing</option>
                        <option value="telefone" <?php echo (isset($dados['origem']) && $dados['origem'] == 'telefone') ? 'selected' : ''; ?>>Telefone</option>
                        <option value="outros" <?php echo (isset($dados['origem']) && $dados['origem'] == 'outros') ? 'selected' : ''; ?>>Outros</option>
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
                          placeholder="Informações adicionais sobre o cliente..."><?php echo isset($dados['observacoes']) ? htmlspecialchars($dados['observacoes']) : ''; ?></textarea>
            </div>

            <!-- Botões -->
            <div class="form-actions">
                <a href="clientes.php" class="btn btn-outline">
                    <i class="fas fa-times"></i> Cancelar
                </a>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Cadastrar Cliente
                </button>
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

