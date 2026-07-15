<?php
// Importa a conexão com o banco de dados
require 'conexao.php';

try {
    // Busca todos os documentos submetidos, ordenando pelos mais recentes (simulação por ID)
    $stmt = $pdo->query("SELECT * FROM ficheiro_estudante_inscricao ORDER BY id_fei DESC");
    $documentos = $stmt->fetchAll();
    
    // Contadores para o Dashboard Estatístico
    $total_docs = count($documentos);
    $fraudes = 0;
    $suspeitos = 0;
    $limpos = 0;

    foreach ($documentos as $doc) {
        if ($doc['status_auditoria'] === 'Fraude Confirmada') $fraudes++;
        elseif ($doc['status_auditoria'] === 'Suspeito') $suspeitos++;
        elseif ($doc['status_auditoria'] === 'Nenhum Risco') $limpos++;
    }

} catch(PDOException $e) {
    die("Erro ao buscar os dados: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SISA - Módulo de Auditoria Forense</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f6f9; margin: 0; padding: 20px; color: #333; }
        .container { max-width: 1200px; margin: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 2px solid #ddd; padding-bottom: 10px; }
        
        /* Dashboard Cards */
        .dashboard { display: flex; gap: 20px; margin-bottom: 30px; }
        .card { flex: 1; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
        .card h3 { margin: 0; font-size: 14px; color: #666; text-transform: uppercase; }
        .card p { margin: 10px 0 0 0; font-size: 28px; font-weight: bold; }
        .c-blue { color: #007bff; } .c-green { color: #28a745; } .c-orange { color: #fd7e14; } .c-red { color: #dc3545; }
        
        /* Tabela de Auditoria */
        table { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.1); border-radius: 8px; overflow: hidden; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
        th { background-color: #f8f9fa; font-weight: 600; color: #495057; }
        tr:hover { background-color: #f1f3f5; }
        
        /* Badges de Status */
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .bg-green { background-color: #d4edda; color: #155724; }
        .bg-orange { background-color: #fff3cd; color: #856404; }
        .bg-red { background-color: #f8d7da; color: #721c24; }
        
        /* Botões */
        .btn { padding: 6px 12px; text-decoration: none; color: white; background-color: #007bff; border-radius: 4px; font-size: 13px; transition: background 0.2s; }
        .btn:hover { background-color: #0056b3; }
        .motivo { font-size: 12px; color: #666; display: block; margin-top: 4px; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h2>SISA - Painel do Revisor (Auditoria de Documentos)</h2>
        <span>Autenticado como: <strong>Funcionário Administrativo</strong></span>
    </div>

    <div class="dashboard">
        <div class="card"><h3 class="c-blue">Total Processados</h3><p class="c-blue"><?= $total_docs ?></p></div>
        <div class="card"><h3 class="c-green">Nenhum Risco</h3><p class="c-green"><?= $limpos ?></p></div>
        <div class="card"><h3 class="c-orange">Suspeitos (Revisão Manual)</h3><p class="c-orange"><?= $suspeitos ?></p></div>
        <div class="card"><h3 class="c-red">Fraudes Confirmadas</h3><p class="c-red"><?= $fraudes ?></p></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID Estudante</th>
                <th>Documento</th>
                <th>Hash (Assinatura Digital)</th>
                <th>Software de Origem</th>
                <th>Status da Auditoria</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($documentos)): ?>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 30px;">Nenhum documento processado ainda.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($documentos as $doc): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($doc['id_est']) ?></strong></td>
                        <td><?= htmlspecialchars($doc['titulo']) ?></td>
                        <td style="font-family: monospace; font-size: 12px; color: #888;">
                            <?= substr(htmlspecialchars($doc['hash_arquivo']), 0, 16) ?>...
                        </td>
                        <td><?= htmlspecialchars($doc['software_criador']) ?></td>
                        <td>
                            <?php 
                                $badge_class = '';
                                if ($doc['status_auditoria'] === 'Nenhum Risco') $badge_class = 'bg-green';
                                elseif ($doc['status_auditoria'] === 'Suspeito') $badge_class = 'bg-orange';
                                elseif ($doc['status_auditoria'] === 'Fraude Confirmada') $badge_class = 'bg-red';
                            ?>
                            <span class="badge <?= $badge_class ?>">
                                <?= htmlspecialchars($doc['status_auditoria']) ?>
                            </span>
                            <?php if ($doc['status_auditoria'] !== 'Nenhum Risco'): ?>
                                <span class="motivo"><?= htmlspecialchars($doc['motivo_suspeita']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="uploads/<?= htmlspecialchars($doc['titulo']) ?>" target="_blank" class="btn">Abrir PDF</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>