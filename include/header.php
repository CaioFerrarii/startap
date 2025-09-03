<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
    <?php if (isset($_SESSION['usuario_logado']) && $_SESSION['usuario_logado']): ?>
    
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-rocket"></i>
                <span class="logo-text"><?php echo SITE_NAME; ?></span>
            </div>
            <button class="sidebar-toggle" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>

        <div class="sidebar-menu">
            <ul>
                <li>
                    <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="menu-section">
                    <span>Clientes</span>
                </li>
                <li>
                    <a href="clientes.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'clientes.php' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Listar Clientes</span>
                    </a>
                </li>
                <li>
                    <a href="cadastro.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'cadastro.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-plus"></i>
                        <span>Novo Cliente</span>
                    </a>
                </li>
                <li>
                    <a href="clientes.php?status=prospecto" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'clientes.php' && isset($_GET['status']) && $_GET['status'] == 'prospecto') ? 'active' : ''; ?>">
                        <i class="fas fa-user-clock"></i>
                        <span>Prospectos</span>
                    </a>
                </li>
                <li>
                    <a href="clientes.php?status=ativo" class="<?php echo (basename($_SERVER['PHP_SELF']) == 'clientes.php' && isset($_GET['status']) && $_GET['status'] == 'ativo') ? 'active' : ''; ?>">
                        <i class="fas fa-user-check"></i>
                        <span>Clientes Ativos</span>
                    </a>
                </li>
                
                <li class="menu-section">
                    <span>Relatórios</span>
                </li>
                <li>
                    <a href="relatorios.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'relatorios.php' ? 'active' : ''; ?>">
                        <i class="fas fa-chart-bar"></i>
                        <span>Relatórios</span>
                    </a>
                </li>
                <li>
                    <a href="exportar.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'exportar.php' ? 'active' : ''; ?>">
                        <i class="fas fa-download"></i>
                        <span>Exportar Dados</span>
                    </a>
                </li>
                
                <?php if ($_SESSION['usuario_nivel'] == 'admin'): ?>
                <li class="menu-section">
                    <span>Sistema</span>
                </li>
                <li>
                    <a href="usuarios.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'usuarios.php' ? 'active' : ''; ?>">
                        <i class="fas fa-user-cog"></i>
                        <span>Usuários</span>
                    </a>
                </li>
                <li>
                    <a href="configuracoes.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'configuracoes.php' ? 'active' : ''; ?>">
                        <i class="fas fa-cog"></i>
                        <span>Configurações</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div class="user-details">
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></span>
                    <span class="user-role"><?php echo ucfirst($_SESSION['usuario_nivel']); ?></span>
                </div>
            </div>
            <a href="logout.php" class="logout-btn" title="Sair do sistema">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Bar -->
        <div class="top-bar">
            <div class="top-bar-left">
                <button class="mobile-menu-toggle" id="mobileMenuToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div class="breadcrumb">
                    <span class="page-name">
                        <?php 
                        $currentPage = basename($_SERVER['PHP_SELF']);
                        switch($currentPage) {
                            case 'dashboard.php': echo 'Dashboard'; break;
                            case 'clientes.php': echo 'Clientes'; break;
                            case 'cadastro.php': echo 'Novo Cliente'; break;
                            case 'editar.php': echo 'Editar Cliente'; break;
                            case 'ver.php': echo 'Visualizar Cliente'; break;
                            case 'relatorios.php': echo 'Relatórios'; break;
                            case 'usuarios.php': echo 'Usuários'; break;
                            case 'configuracoes.php': echo 'Configurações'; break;
                            default: echo 'Sistema'; break;
                        }
                        ?>
                    </span>
                </div>
            </div>
            
            <div class="top-bar-right">
                <!-- Notificações -->
                <div class="notifications">
                    <div class="notification-icon">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge">3</span>
                    </div>
                </div>

                <!-- Perfil do usuário -->
                <div class="user-menu">
                    <div class="user-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="user-dropdown">
                        <a href="perfil.php"><i class="fas fa-user"></i> Meu Perfil</a>
                        <a href="configuracoes.php"><i class="fas fa-cog"></i> Configurações</a>
                        <div class="dropdown-divider"></div>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php 
        $mensagem = getMensagem();
        if ($mensagem): 
        ?>
        <div class="alert alert-<?php echo $mensagem['tipo']; ?> alert-dismissible">
            <i class="fas fa-<?php echo $mensagem['tipo'] == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo $mensagem['texto']; ?>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php endif; ?>

        <!-- Page Content -->
        <div class="content-wrapper">
    
    <?php else: ?>
        <!-- Para páginas que não requerem login (como login.php) -->
    <?php endif; ?>

