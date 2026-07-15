<?php
require 'conexao.php';

// A senha que queremos definir
$senha_correta = "123456";

// Gera o hash de forma limpa pelo PHP
$hash_novo = password_hash($senha_correta, PASSWORD_DEFAULT);

// Atualiza o banco de dados
try {
    $stmt = $pdo->prepare("UPDATE admin_user SET senha = ? WHERE email = ?");
    $stmt->execute([$hash_novo, 'admin@sisa.com']);
    
    echo "Sucesso! O hash no banco de dados foi atualizado para: <br> <b>$hash_novo</b>";
    echo "<br><br> Tente fazer login agora. (Apague este ficheiro após usar)";
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage();
}
?>