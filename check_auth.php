<?php
session_start();

// Se a sessão 'logged_in' não existir ou não for verdadeira, redireciona para a página de login.
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
?>