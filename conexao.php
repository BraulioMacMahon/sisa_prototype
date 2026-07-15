<?php
// Configurações do banco de dados
$host = 'localhost';
$dbname = 'imetro2';
$username = 'root'; // Usuário padrão do XAMPP
$password = '';     // O XAMPP vem sem senha por padrão

try {
    // Criação da conexão PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    
    // Configura o PDO para lançar exceções em caso de erro
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Descomente a linha abaixo apenas para testar a conexão
    // echo "Conexão com o banco imetro2 estabelecida com sucesso!";
    
} catch(PDOException $e) {
    die("Erro de conexão falhou: " . $e->getMessage());
}
?>