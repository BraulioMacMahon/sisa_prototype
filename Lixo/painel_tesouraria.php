<?php
session_start();
require 'conexao.php';

// Proteção: Apenas Tesoureiros têm acesso
if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] !== 'Tesoureiro') {
    die("Acesso restrito. Área exclusiva da Tesouraria.");
}

// Lógica de Auditoria: Atualizar status caso o tesoureiro clique num botão
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    $id_fei = $_POST['id_fei'];
    $novo_status = ($_POST['acao'] === 'aprovar') ? 'Nenhum Risco' : 'Fraude Confirmada';
    
    $stmt_update = $pdo->prepare("UPDATE ficheiro_estudante_inscricao SET status_auditoria = ? WHERE id_fei = ?");
    $stmt_update->execute([$novo_status, $id_fei]);
}

// Query: Busca apenas documentos financeiros e o nome do aluno
$query = "SELECT f.*, e.nome 
          FROM ficheiro_estudante_inscricao f
          JOIN estudante_inscricao e ON f.id_est = e.id_est
          WHERE f.tipo_documento = 'Financeiro'
          ORDER BY f.id_fei DESC";
$documentos = $pdo->query($query)->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>SISA - Painel de Tesouraria</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; padding: 20px; }
        .container { max-width: 1100px; margin: auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #002b5e; border-bottom: 2px solid #002b5e; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        .btn { padding: 5px 10px; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; }
        .btn-green { background-color: #28a745; color: white; }
        .btn-red { background-color: #dc3545; color: white; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        .bg-orange { background-color: #fff3cd; color: #856404; }
    </style>
</head>
<body>

<div class="container">
    <h2>Gestão de Comprovativos Financeiros</h2>
    
    <table>
        <thead>
            <tr>
                <th>Estudante</th>
                <th>Data Upload</th>
                <th>Hash (Assinatura)</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($documentos as $doc): ?>
            <tr>
                <td><?= htmlspecialchars($doc['nome']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($doc['data_criacao_pdf'] ?? 'now')) ?></td>
                <td style="font-family: monospace; font-size: 11px;"><?= substr($doc['hash_arquivo'], 0, 12) ?>...</td>
                <td>
                    <span class="badge <?= ($doc['status_auditoria'] == 'Suspeito') ? 'bg-orange' : '' ?>">
                        <?= $doc['status_auditoria'] ?>
                    </span>
                </td>
                <td>
                    <a href="uploads/<?= $doc['doc'] ?>" target="_blank" class="btn" style="background:#007bff; color:white; text-decoration:none;">Ver PDF</a>
                    
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="id_fei" value="<?= $doc['id_fei'] ?>">
                        <button type="submit" name="acao" value="aprovar" class="btn btn-green">Validar</button>
                        <button type="submit" name="acao" value="reprovar" class="btn btn-red">Fraude</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>