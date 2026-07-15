<?php
// Exibição de erros ativada para facilitar o desenvolvimento
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'conexao.php';

$mensagem_alerta = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['documento'])) {
    $arquivo = $_FILES['documento'];
    
    // Simulando o ID de um estudante na sessão
    $id_estudante = 'ID-ESTUDANTE-TESTE';

    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        $mensagem_alerta = "<div class='alert alert-error'>Erro no upload do arquivo.</div>";
    } else {
        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        
        if ($extensao !== 'pdf') {
            $mensagem_alerta = "<div class='alert alert-error'>Erro: O sistema aceita apenas arquivos PDF.</div>";
        } else {
            $caminho_temporario = $arquivo['tmp_name'];
            
            // 1. Geração da Hash
            $hash_arquivo = hash_file('sha256', $caminho_temporario);

            // 2. Extração de Metadados
            $conteudo_pdf = file_get_contents($caminho_temporario);
            preg_match('/\/Creator\s*\((.*?)\)/i', $conteudo_pdf, $match_creator);
            preg_match('/\/Producer\s*\((.*?)\)/i', $conteudo_pdf, $match_producer);
            preg_match('/\/CreationDate\s*\((.*?)\)/i', $conteudo_pdf, $match_date);

            $software_criador = !empty($match_creator[1]) ? $match_creator[1] : (!empty($match_producer[1]) ? $match_producer[1] : 'Desconhecido');
            $data_criacao_pdf = !empty($match_date[1]) ? $match_date[1] : 'Desconhecida';

            // 3. Regras Antifraude
            $status_auditoria = 'Nenhum Risco';
            $motivo_suspeita = 'O documento parece íntegro.';
            $softwares_proibidos = ['photoshop', 'canva', 'coreldraw', 'illustrator', 'gimp'];
            $software_lower = strtolower($software_criador);

            foreach ($softwares_proibidos as $software) {
                if (strpos($software_lower, $software) !== false) {
                    $status_auditoria = 'Suspeito';
                    $motivo_suspeita = "Alerta: O documento foi manipulado num software de edição gráfica ($software_criador).";
                    break;
                }
            }

            // 4. Verificação de Duplicidade
            $stmt = $pdo->prepare("SELECT id_fei FROM ficheiro_estudante_inscricao WHERE hash_arquivo = ?");
            $stmt->execute([$hash_arquivo]);
            if ($stmt->rowCount() > 0) {
                $status_auditoria = 'Fraude Confirmada';
                $motivo_suspeita = "Hash duplicada. Este exato comprovativo já foi submetido anteriormente.";
            }

            // 5. Salvar Arquivo
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }

            $nome_arquivo_final = time() . "_" . basename($arquivo['name']);
            $caminho_destino = "uploads/" . $nome_arquivo_final;

            if (move_uploaded_file($caminho_temporario, $caminho_destino)) {
                // Captura o tipo secretamente, sem o aluno ter de preencher dados
$tipo_doc = isset($_POST['tipo_doc']) ? $_POST['tipo_doc'] : 'Financeiro';

// Nova query de inserção com o tipo mapeado
$sql = "INSERT INTO ficheiro_estudante_inscricao 
        (id_fei, titulo, doc, id_est, tipo_documento, hash_arquivo, software_criador, data_criacao_pdf, status_auditoria, motivo_suspeita) 
        VALUES (UUID(), ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt_insert = $pdo->prepare($sql);
                $stmt_insert->execute([
                    "Comprovativo de Inscrição", 
                    $nome_arquivo_final, 
                    $id_estudante, 
                    $hash_arquivo, 
                    $software_criador, 
                    $data_criacao_pdf, 
                    $status_auditoria, 
                    $motivo_suspeita
                ]);

                $mensagem_alerta = "<div class='alert alert-success'>Documento enviado com sucesso! O seu processo está agora em análise.</div>";
            } else {
                $mensagem_alerta = "<div class='alert alert-error'>Falha ao guardar o documento no servidor.</div>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal do Estudante - Upload de Documentos</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #e9ecef;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            color: #333;
        }
        .upload-card {
            background-color: #fff;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            text-align: center;
            width: 100%;
            max-width: 450px;
        }
        .upload-card h2 {
            margin-top: 0;
            color: #2c3e50;
            font-size: 24px;
        }
        .upload-card p {
            color: #6c757d;
            font-size: 14px;
            margin-bottom: 30px;
        }
        .file-input-wrapper {
            border: 2px dashed #adb5bd;
            border-radius: 8px;
            padding: 30px;
            margin-bottom: 20px;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
        }
        .file-input-wrapper:hover {
            border-color: #007bff;
            background-color: #eef2f5;
        }
        input[type="file"] {
            width: 100%;
            cursor: pointer;
        }
        .btn-submit {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 12px 20px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-weight: bold;
            transition: background 0.3s;
        }
        .btn-submit:hover {
            background-color: #0056b3;
        }
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-size: 14px;
            text-align: left;
        }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>

    <div class="upload-card">
        <h2>Envio de Comprovativo</h2>
        <p>Anexe o seu documento em formato PDF. A extração de dados e validação será feita automaticamente pelo sistema.</p>

        <?= $mensagem_alerta ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="file-input-wrapper">
                <input type="file" name="documento" accept="application/pdf" required>
            </div>
            <button type="submit" class="btn-submit">Submeter Documento</button>
        </form>
    </div>

</body>
</html>