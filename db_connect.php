<?php
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = ''; // Senha em branco
$dbName = 'comparativo';

$conn = new mysqli($dbHost, $dbUser, $dbPass, $dbName);

// Verifica a conexão
if ($conn->connect_error) {
    // Em um ambiente de produção, você não deve exibir o erro diretamente.
    die("Falha na conexão com o banco de dados: " . $conn->connect_error);
}
?>