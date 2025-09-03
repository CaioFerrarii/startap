<?php
require_once 'config.php';

// Destruir todas as variáveis de sessão
$_SESSION = array();

// Se for desejado, também destruir o cookie de sessão
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-42000, '/');
}

// Destruir a sessão
session_destroy();

// Redirecionar para a página de login
header("Location: login.php");
exit();
?>

