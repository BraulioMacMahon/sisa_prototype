<?php
session_start();
require 'conexao.php';

// Proteção da Rota: Garante que apenas usuários com perfil 'Estudante' acessem esta tela
if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] !== 'Estudante') {
    die("Acesso negado. Por favor, inicie sessão através do portal central.");
}

$id_estudante = $_SESSION['usuario_id']; // Recupera o ID do estudante que fez login
$mensagem_alerta = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['documento'])) {
    $arquivo = $_FILES['documento'];
    
    // Captura a categoria silenciosamente a partir da interface
    $tipo_documento = isset($_POST['tipo_documento']) ? $_POST['tipo_documento'] : 'Financeiro';

    if ($arquivo['error'] !== UPLOAD_ERR_OK) {
        $mensagem_alerta = "<div class='alert alert-error'>Erro no upload do arquivo.</div>";
    } else {
        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        
        if ($extensao !== 'pdf') {
            $mensagem_alerta = "<div class='alert alert-error'>Erro: O sistema aceita apenas arquivos PDF.</div>";
        } else {
            $caminho_temporario = $arquivo['tmp_name'];
            
            // 1. Geração da Hash (Assinatura Digital)
            $hash_arquivo = hash_file('sha256', $caminho_temporario);

            // 2. Extração de Metadados Ocultos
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

            // 4. Verificação de Duplicidade no Banco de Dados
            $stmt = $pdo->prepare("SELECT id_fei FROM ficheiro_estudante_inscricao WHERE hash_arquivo = ?");
            $stmt->execute([$hash_arquivo]);
            if ($stmt->rowCount() > 0) {
                $status_auditoria = 'Fraude Confirmada';
                $motivo_suspeita = "Hash duplicada. Este exato arquivo já foi submetido anteriormente no sistema.";
            }

            // 5. Salvar Arquivo e Registrar na Base de Dados
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }

            $nome_arquivo_final = time() . "_" . basename($arquivo['name']);
            $caminho_destino = "uploads/" . $nome_arquivo_final;

            if (move_uploaded_file($caminho_temporario, $caminho_destino)) {
                // Inserção incluindo a nova coluna `tipo_documento`
                $sql = "INSERT INTO ficheiro_estudante_inscricao 
                        (id_fei, titulo, doc, id_est, tipo_documento, hash_arquivo, software_criador, data_criacao_pdf, status_auditoria, motivo_suspeita) 
                        VALUES (UUID(), ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt_insert = $pdo->prepare($sql);
                $stmt_insert->execute([
                    "Documento Submetido", 
                    $nome_arquivo_final, 
                    $id_estudante,
                    $tipo_documento, // A variável que separa os fluxos
                    $hash_arquivo, 
                    $software_criador, 
                    $data_criacao_pdf, 
                    $status_auditoria, 
                    $motivo_suspeita
                ]);

                $mensagem_alerta = "<div class='alert alert-success'>O seu documento ($tipo_documento) foi enviado com sucesso e está sob análise.</div>";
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
    <title>Painel do Estudante - SISA</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; margin: 0; padding: 0; color: #333; }
        .navbar { background-color: #002b5e; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .navbar h1 { margin: 0; font-size: 20px; }
        .navbar a { color: #ffcc00; text-decoration: none; font-weight: bold; font-size: 14px; }
        
        .container { max-width: 900px; margin: 50px auto; padding: 20px; }
        .header-text { text-align: center; margin-bottom: 40px; }
        .header-text p { color: #666; }

        .cards-wrapper { display: flex; gap: 30px; justify-content: center; }
        
        /* Design das Áreas de Upload */
        .upload-card {
            background: white; border-radius: 10px; padding: 40px 20px; width: 45%;
            text-align: center; box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            border: 2px solid transparent; transition: all 0.3s ease;
        }
        .upload-card.financeiro { border-top: 5px solid #28a745; }
        .upload-card.academico { border-top: 5px solid #007bff; }
        .upload-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
        
        .upload-card h3 { margin-top: 0; font-size: 20px; }
        .upload-card p { font-size: 13px; color: #777; margin-bottom: 25px; min-height: 40px; }
        
        /* Escondendo o input real e estilizando o botão de label */
        input[type="file"] { display: none; }
        .btn-upload {
            display: inline-block; padding: 12px 25px; color: white; border-radius: 5px;
            cursor: pointer; font-weight: bold; transition: opacity 0.3s; width: 80%;
        }
        .btn-financeiro { background-color: #28a745; }
        .btn-academico { background-color: #007bff; }
        .btn-upload:hover { opacity: 0.8; }

        .alert { padding: 15px; border-radius: 5px; margin-bottom: 25px; text-align: center; font-weight: bold; }
        .alert-success { background-color: #d4edda; color: #155724; }
        .alert-error { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>

    <div class="navbar">
        <h1>SISA - Portal do Estudante</h1>
        <a href="logout.php">Encerrar Sessão</a>
    </div>

    <div class="container">
        <div class="header-text">
            <h2>Envio de Documentos</h2>
            <p>Selecione a categoria correspondente. O arquivo será analisado e encaminhado automaticamente ao departamento correto.</p>
        </div>

        <?= $mensagem_alerta ?>

        <div class="cards-wrapper">
            
            <div class="upload-card financeiro">
                <h3>Comprovativo Financeiro</h3>
                <p>Borderôs, talões de depósito e comprovativos de transferência bancária.</p>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="tipo_documento" value="Financeiro">
                    <label class="btn-upload btn-financeiro">
                        Anexar PDF Financeiro
                        <input type="file" name="documento" accept="application/pdf" required onchange="this.form.submit()">
                    </label>
                </form>
            </div>

            <div class="upload-card academico">
                <h3>Trabalho Acadêmico</h3>
                <p>Exercícios, relatórios, monografias e TCCs para avaliação dos professores.</p>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="tipo_documento" value="Academico">
                    <label class="btn-upload btn-academico">
                        Anexar PDF Acadêmico
                        <input type="file" name="documento" accept="application/pdf" required onchange="this.form.submit()">
                    </label>
                </form>
            </div>

        </div>
    </div>

</body>
</html>