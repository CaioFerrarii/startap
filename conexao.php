<?php
$servername = "localhost";   // normalmente localhost
$username   = "root";        // padrão do XAMPP
$password   = "";            // em branco no XAMPP, ou sua senha se configurou
$dbname     = "startap";   // troque pelo nome do banco que você criou no phpMyAdmin

$conn = new mysqli($servername, $username, $password, $dbname);
?>