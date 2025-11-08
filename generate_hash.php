<?php
// Defina a senha que você quer usar aqui
$passwordToHash = 'password123';

// Gera o hash seguro
$hashedPassword = password_hash($passwordToHash, PASSWORD_DEFAULT);

// Exibe o hash na tela
echo "Senha: " . htmlspecialchars($passwordToHash) . "<br>";
echo "Hash Gerado: <br>";
echo '<textarea rows="3" cols="70" readonly>' . htmlspecialchars($hashedPassword) . '</textarea>';
?>