<?php
require_once 'config.php';

// Se já estiver logado, redireciona para o dashboard
if (isset($_SESSION['usuario_logado'])) {
    header("Location: dashboard.php");
    exit();
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $usuario = limparDados($_POST['usuario']);
    $senha = $_POST['senha'];
    
    if (empty($usuario) || empty($senha)) {
        $erro = 'Por favor, preencha todos os campos.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, usuario, senha, nome, email, nivel FROM usuarios WHERE usuario = ? AND ativo = 1");
            $stmt->execute([$usuario]);
            $user = $stmt->fetch();
            
            if ($user && $senha === $user['senha'])  {
                $_SESSION['usuario_logado'] = true;
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['usuario_nome'] = $user['nome'];
                $_SESSION['usuario_login'] = $user['usuario'];
                $_SESSION['usuario_nivel'] = $user['nivel'];
                
                header("Location: dashboard.php");
                exit();
            } else {
                $erro = 'Usuário ou senha incorretos.';
            }
        } catch(PDOException $e) {
            $erro = 'Erro no sistema. Tente novamente.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/styles.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-header">
            <div class="logo">
                <i class="fas fa-rocket"></i>
            </div>
            <h1><?php echo SITE_NAME; ?></h1>
            <p>Sistema de Gestão de Clientes</p>
        </div>

        <?php if (!empty($erro)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?php echo $erro; ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="login-form" id="loginForm">
            <div class="form-group">
                <div class="input-group">
                    <i class="fas fa-user"></i>
                    <input type="text" name="usuario" class="form-control" placeholder="Nome de usuário" required>
                </div>
            </div>

            <div class="form-group">
                <div class="input-group">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="senha" class="form-control" placeholder="Senha" required>
                </div>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-sign-in-alt"></i>
                    Entrar no Sistema
                </button>
            </div>
        </form>

        <div class="login-info">
            <div class="info-card">
                <h4>Usuário Padrão:</h4>
                <p><strong>Usuário:</strong> admin</p>
                <p><strong>Senha:</strong> admin123</p>
            </div>
        </div>
    </div>

    <script src="assets/script.js"></script>
    <script>
        // Adicionar animação no formulário de login
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('loginForm');
            const inputs = form.querySelectorAll('.form-control');
            
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                    if (this.value === '') {
                        this.parentElement.classList.remove('focused');
                    }
                });
            });
        });
    </script>
</body>
</html>