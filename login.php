<?php
session_start();
require 'conexao.php';

// 1. Segurança: Destruir sessão anterior ao entrar na página de login
if (isset($_SESSION['usuario_id'])) {
    session_destroy();
    session_start();
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    try {
        // --- TENTA LOGIN COMO ADMIN ---
        $stmt = $pdo->prepare("SELECT id_user, senha FROM admin_user WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($senha, $user['senha'])) {
            $_SESSION['usuario_id'] = $user['id_user'];
            $_SESSION['perfil'] = 'Admin';
            header("Location: painel_admin.php");
            exit;
        }

        // --- TENTA LOGIN COMO ESTUDANTE ---
        $stmt = $pdo->prepare("SELECT id_est, senha FROM estudante_inscricao WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($senha, $user['senha'])) {
            $_SESSION['usuario_id'] = $user['id_est'];
            $_SESSION['perfil'] = 'Estudante';
            header("Location: painel_estudante.php");
            exit;
        }

        // --- TENTA LOGIN COMO PROFESSOR ---
        $stmt = $pdo->prepare("SELECT id_professor, senha FROM professor WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($senha, $user['senha'])) {
            $_SESSION['usuario_id'] = $user['id_professor'];
            $_SESSION['perfil'] = 'Professor';
            header("Location: painel_docente.php");
            exit;
        }

        // --- TENTA LOGIN COMO FUNCIONÁRIO (TESOURARIA/GERAL) ---
        $stmt = $pdo->prepare("
            SELECT f.id_func, f.senha, c.cargo 
            FROM funcionario f 
            JOIN cargo c ON f.id_cargo = c.id_cargo 
            WHERE f.email = ?
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($senha, $user['senha'])) {
            $_SESSION['usuario_id'] = $user['id_func'];
            
            // Lógica de Direcionamento por Cargo
            if (stripos($user['cargo'], 'Tesoureiro') !== false) {
                $_SESSION['perfil'] = 'Tesoureiro';
                header("Location: painel_tesouraria.php");
            } else {
                $_SESSION['perfil'] = 'Funcionario';
                header("Location: painel_geral.php");
            }
            exit;
        }

        $erro = "E-mail ou palavra-passe incorretos.";

    } catch (PDOException $e) {
        $erro = "Erro de sistema: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISA - Login</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-card { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 350px; }
        h2 { text-align: center; color: #333; margin-bottom: 25px; }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ccc; border-radius: 5px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #002b5e; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; }
        button:hover { background: #004085; }
        .alert { color: #d9534f; background: #fdf7f7; padding: 10px; border-radius: 5px; margin-bottom: 15px; text-align: center; font-size: 0.9em; border: 1px solid #ebccd1; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Entrar no SISA</h2>
        <?php if ($erro): ?><div class="alert"><?= $erro ?></div><?php endif; ?>
        <form method="POST">
            <input type="email" name="email" placeholder="E-mail Institucional" required>
            <input type="password" name="senha" placeholder="Palavra-passe" required>
            <button type="submit">Aceder ao Sistema</button>
        </form>
    </div>
</body>
</html>