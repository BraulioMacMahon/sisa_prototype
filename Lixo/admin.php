<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] !== 'Admin') {
    die("Acesso negado.");
}

// Lógica para Adicionar Utilizador (Exemplo para Estudante)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] == 'adicionar') {
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $senha = password_hash($_POST['senha'], PASSWORD_DEFAULT);
    
    // Inserção simples (Adapte conforme as colunas obrigatórias da sua tabela)
    $stmt = $pdo->prepare("INSERT INTO estudante_inscricao (id_est, nome, email, senha) VALUES (UUID(), ?, ?, ?)");
    $stmt->execute([$nome, $email, $senha]);
}

// Obter contagens para o Dashboard
$total_estudantes = $pdo->query("SELECT COUNT(*) FROM estudante_inscricao")->fetchColumn();
$total_professores = $pdo->query("SELECT COUNT(*) FROM professor")->fetchColumn();

$aba = $_GET['aba'] ?? 'estudantes';
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>SISA | Painel Administrativo</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Segoe UI', sans-serif; display: flex; margin: 0; background: #f4f6f9; }
        .sidebar { width: 250px; background: #002b5e; color: white; height: 100vh; padding: 20px; }
        .main-content { flex: 1; padding: 30px; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .btn-add { background: #28a745; color: white; padding: 10px 15px; border-radius: 5px; text-decoration: none; display: inline-block; }
        table { width: 100%; border-collapse: collapse; background: white; }
        th, td { padding: 15px; border-bottom: 1px solid #eee; text-align: left; }
    </style>
</head>
<body>

<div class="sidebar">
    <h3>SISA Admin</h3>
    <hr>
    <ul style="list-style: none; padding:0;">
        <li><a href="?aba=estudantes" style="color:white; text-decoration:none;">Estudantes</a></li>
        <br>
        <li><a href="?aba=professores" style="color:white; text-decoration:none;">Professores</a></li>
    </ul>
</div>

<div class="main-content">
    <div class="stats-grid">
        <div class="card"><h4>Estudantes</h4><p><?= $total_estudantes ?> registados</p></div>
        <div class="card"><h4>Professores</h4><p><?= $total_professores ?> registados</p></div>
        <div class="card"><h4>Sistema</h4><p>Online</p></div>
    </div>

    <div class="card">
        <h3>Gestão de <?= ucfirst($aba) ?></h3>
        <button onclick="document.getElementById('form-add').style.display='block'" class="btn-add">+ Adicionar Novo</button>
        
        <div id="form-add" style="display:none; margin-top:20px; background:#f8f9fa; padding:15px;">
            <form method="POST">
                <input type="hidden" name="acao" value="adicionar">
                <input type="text" name="nome" placeholder="Nome Completo" required>
                <input type="email" name="email" placeholder="E-mail" required>
                <input type="password" name="senha" placeholder="Senha Provisória" required>
                <button type="submit">Guardar</button>
            </form>
        </div>

        <table>
            <thead>
                <tr><th>Nome</th><th>E-mail</th><th>Ações</th></tr>
            </thead>
            <tbody>
                <?php
                $tabela = ($aba == 'estudantes') ? 'estudante_inscricao' : 'professor';
                $dados = $pdo->query("SELECT * FROM $tabela LIMIT 50")->fetchAll();
                foreach($dados as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['nome']) ?></td>
                    <td><?= htmlspecialchars($item['email']) ?></td>
                    <td>
                        <a href="#" style="color:red;"><i class="fa fa-trash"></i></a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>