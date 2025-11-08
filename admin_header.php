<?php
require_once 'check_auth.php'; // Garante que o usuário está logado

// Define valores padrão para evitar erros
$pageTitle = $pageTitle ?? 'Painel Admin';
$activePage = $activePage ?? '';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Pose Compare</title>
    <link href="https://bootswatch.com/5/solar/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        body { padding-top: 80px; } /* Aumenta o espaço para a navbar fixa */
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="admin.php">Painel Admin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'poses') ? 'active' : ''; ?>" href="admin.php">Gerenciar Poses</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($activePage === 'users') ? 'active' : ''; ?>" href="users.php">Gerenciar Usuários</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php" target="_blank" title="Abrir em nova aba"><i class="bi bi-box-arrow-up-right me-1"></i>Abrir Comparador</a>
                    </li>
                </ul>
                <span class="navbar-text me-3">Olá, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="logout.php" class="btn btn-danger btn-sm">Sair</a>
            </div>
        </div>
    </nav>
    <div class="container mt-5"> <!-- Container principal para o conteúdo da página -->