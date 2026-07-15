<?php
session_start();
require 'conexao.php';

// Proteção: Apenas Professores têm acesso
if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] !== 'Professor') {
    die("Acesso restrito. Área exclusiva do corpo docente.");
}

// Lógica para marcar trabalho como "Avaliado"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_fei'])) {
    $id_fei = $_POST['id_fei'];
    // Atualiza status para 'Avaliado' (status customizado para professores)
    $stmt_update = $pdo->prepare("UPDATE ficheiro_estudante_inscricao SET status_auditoria = 'Avaliado' WHERE id_fei = ?");
    $stmt_update->execute([$id_fei]);
}

// Query: Busca apenas documentos Acadêmicos
$query = "SELECT f.*, e.nome 
          FROM ficheiro_estudante_inscricao f
          JOIN estudante_inscricao e ON f.id_est = e.id_est
          WHERE f.tipo_documento = 'Academico'
          ORDER BY f.id_fei DESC";
$documentos = $pdo->query($query)->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>SISA - Painel do Docente</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f8f9fa; padding: 20px; }
        .container { max-width: 1100px; margin: auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { color: #007bff; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        .btn-download { background-color: #6c757d; color: white; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 12px; }
        .btn-check { background-color: #28a745; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 12px; }
        .status-badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        .bg-blue { background-color: #cce5ff; color: #004085; }
    </style>
</head>
<body>

<div class="container">
    <h2>Gestão de Trabalhos Académicos</h2>
    
    <table>
        <thead>
            <tr>
                <th>Estudante</th>
                <th>Software Criador</th>
                <th>Data Submissão</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($documentos as $doc): ?>
            <tr>
                <td><strong><?= htmlspecialchars($doc['nome']) ?></strong></td>
                <td><?= htmlspecialchars($doc['software_criador']) ?></td>
                <td><?= date('d/m/Y H:i', strtotime($doc['data_criacao_pdf'] ?? 'now')) ?></td>
                <td>
                    <span class="status-badge <?= ($doc['status_auditoria'] == 'Avaliado') ? 'bg-blue' : '' ?>">
                        <?= $doc['status_auditoria'] ?>
                    </span>
                </td>
                <td>
                    <a href="uploads/<?= $doc['doc'] ?>" target="_blank" class="btn-download">Baixar PDF</a>
                    
                    <?php if ($doc['status_auditoria'] !== 'Avaliado'): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="id_fei" value="<?= $doc['id_fei'] ?>">
                        <button type="submit" class="btn-check">Marcar como Avaliado</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>