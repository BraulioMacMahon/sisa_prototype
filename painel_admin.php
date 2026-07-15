<?php
session_start();
require 'conexao.php';

// 1. VERIFICAÇÃO DE AUTENTICAÇÃO E AUTORIZAÇÃO
if (!isset($_SESSION['perfil']) || $_SESSION['perfil'] !== 'Admin') {
    http_response_code(403);
    die("Acesso negado. Nível de privilégio insuficiente.");
}

// 2. GERAÇÃO DE TOKEN CSRF (Cross-Site Request Forgery)
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// 3. ALLOWLIST PARA TABELAS (Prevenção rigorosa de SQL Injection)
// Mapeia o parâmetro 'aba' para a tabela real e a sua chave primária correspondente no banco de dados.
$entidades_permitidas = [
    'administradores' => ['tabela' => 'admin_user', 'pk' => 'id_user'],
    'estudantes'      => ['tabela' => 'estudante_inscricao', 'pk' => 'id_est'],
    'professores'     => ['tabela' => 'professor', 'pk' => 'id_professor'],
    'funcionarios'    => ['tabela' => 'funcionario', 'pk' => 'id_func']
];

$aba = $_GET['aba'] ?? 'estudantes';
if (!array_key_exists($aba, $entidades_permitidas)) {
    die("Entidade inválida.");
}

$tabela_atual = $entidades_permitidas[$aba]['tabela'];
$pk_atual = $entidades_permitidas[$aba]['pk'];

$mensagem = '';
$mensagem_tipo = 'success';

$cursos = $pdo->query("SELECT id_curso, curso FROM curso WHERE status = 'Ativo' LIMIT 50")->fetchAll();
$periodos = $pdo->query("SELECT id_periodo, periodo FROM periodo WHERE status = 'Ativo' LIMIT 50")->fetchAll();
$contratos = $pdo->query("SELECT id_contrato, contrato FROM contrato WHERE status = 'Ativo' LIMIT 50")->fetchAll();
$cargos = $pdo->query("SELECT id_cargo, cargo FROM cargo LIMIT 50")->fetchAll();
$admin_users = $pdo->query("SELECT id_user, nome FROM admin_user LIMIT 50")->fetchAll();

$default_id_curso = $cursos[0]['id_curso'] ?? null;
$default_id_periodo = $periodos[0]['id_periodo'] ?? null;
$default_id_contrato = $contratos[0]['id_contrato'] ?? null;
$default_id_cargo = $cargos[0]['id_cargo'] ?? null;
$default_id_user = $admin_users[0]['id_user'] ?? null;

// 4. PROCESSAMENTO DO CRUD (POST Requests)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificação do Token CSRF
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die("Falha na validação de segurança (CSRF).");
    }

    $acao = $_POST['acao'] ?? '';
    
    try {
        // CREATE: Adicionar Utilizador
        if ($acao === 'adicionar') {
            $nome = trim($_POST['nome']);
            $email = trim(filter_var($_POST['email'], FILTER_SANITIZE_EMAIL));
            $senha_hash = password_hash($_POST['senha'], PASSWORD_BCRYPT);

            if ($aba === 'administradores') {
                $stmt = $pdo->prepare("INSERT INTO admin_user (id_user, nome, email, senha) VALUES (UUID(), :nome, :email, :senha)");
                $stmt->execute([':nome' => $nome, ':email' => $email, ':senha' => $senha_hash]);
                $mensagem = "Administrador adicionado com sucesso!";
            } elseif ($aba === 'funcionarios') {
                $contacto = trim($_POST['contacto'] ?? '');
                $bi = trim($_POST['bi'] ?? '');
                $id_user = $_POST['id_user'] ?? $default_id_user;
                $id_cargo = $_POST['id_cargo'] ?? $default_id_cargo;
                $codigo = trim($_POST['codigo'] ?? '0');

                if (!$id_user || !$id_cargo) {
                    throw new Exception('Selecione um utilizador e um cargo válidos para o funcionário.');
                }

                $stmt = $pdo->prepare("INSERT INTO funcionario (id_func, nome, contacto, bi, status, id_user, id_cargo, senha, foto, email, codigo) VALUES (UUID(), :nome, :contacto, :bi, 'Ativo', :id_user, :id_cargo, :senha, '', :email, :codigo)");
                $stmt->execute([
                    ':nome' => $nome,
                    ':contacto' => $contacto,
                    ':bi' => $bi,
                    ':id_user' => $id_user,
                    ':id_cargo' => $id_cargo,
                    ':senha' => $senha_hash,
                    ':email' => $email,
                    ':codigo' => $codigo
                ]);
                $mensagem = "Funcionário adicionado com sucesso!";
            } elseif ($aba === 'professores') {
                $genero = $_POST['genero'] ?? 'Masculino';
                $nacionalidade = trim($_POST['nacionalidade'] ?? 'Desconhecido');
                $nomepai = trim($_POST['nomepai'] ?? '');
                $nomemae = trim($_POST['nomemae'] ?? '');
                $bi = trim($_POST['bi'] ?? '');
                $contacto = trim($_POST['contacto'] ?? '');
                $whatsapp = trim($_POST['whatsapp'] ?? '');
                $contactoemergencia = trim($_POST['contactoemergencia'] ?? '');
                $anoexperienca = intval($_POST['anoexperienca'] ?? 0);
                $titulacao = trim($_POST['titulacao'] ?? '');
                $iban = trim($_POST['iban'] ?? '');
                $tiposangue = trim($_POST['tiposangue'] ?? '');
                $codigo = intval($_POST['codigo'] ?? 0);
                $estadocivil = trim($_POST['estadocivil'] ?? 'Solteiro');
                $id_contrato = $_POST['id_contrato'] ?? $default_id_contrato;
                $id_user = $_POST['id_user'] ?? $default_id_user;

                if (!$id_contrato || !$id_user) {
                    throw new Exception('Selecione um contrato e um utilizador admin válidos para o professor.');
                }

                $stmt = $pdo->prepare("INSERT INTO professor (id_professor, nome, genero, nacionalidade, nomepai, nomemae, bi, contacto, whatsapp, email, contactoemergencia, anoexperienca, titulacao, iban, tiposangue, codigo, senha, status, data_nascimento, data_admissao, data_criacao, data_atualizacao, id_contrato, id_user, foto, estadocivil) VALUES (UUID(), :nome, :genero, :nacionalidade, :nomepai, :nomemae, :bi, :contacto, :whatsapp, :email, :contactoemergencia, :anoexperienca, :titulacao, :iban, :tiposangue, :codigo, :senha, 'Ativo', NULL, NULL, CURDATE(), CURDATE(), :id_contrato, :id_user, '', :estadocivil)");
                $stmt->execute([
                    ':nome' => $nome,
                    ':genero' => $genero,
                    ':nacionalidade' => $nacionalidade,
                    ':nomepai' => $nomepai,
                    ':nomemae' => $nomemae,
                    ':bi' => $bi,
                    ':contacto' => $contacto,
                    ':whatsapp' => $whatsapp,
                    ':email' => $email,
                    ':contactoemergencia' => $contactoemergencia,
                    ':anoexperienca' => $anoexperienca,
                    ':titulacao' => $titulacao,
                    ':iban' => $iban,
                    ':tiposangue' => $tiposangue,
                    ':codigo' => $codigo,
                    ':senha' => $senha_hash,
                    ':id_contrato' => $id_contrato,
                    ':id_user' => $id_user,
                    ':estadocivil' => $estadocivil
                ]);
                $mensagem = "Professor adicionado com sucesso!";
            } else {
                $contacto = trim($_POST['contacto'] ?? '');
                $bi = trim($_POST['bi'] ?? '');
                $id_curso = $_POST['id_curso'] ?? $default_id_curso;
                $id_periodo = $_POST['id_periodo'] ?? $default_id_periodo;
                $codigo = intval($_POST['codigo'] ?? 0);

                if (!$id_curso || !$id_periodo) {
                    throw new Exception('Não existem cursos ou períodos ativos configurados para criar um estudante.');
                }

                if ($contacto === '') {
                    $contacto = '000000000';
                }
                if ($bi === '') {
                    $bi = '000000000';
                }

                $stmt = $pdo->prepare("INSERT INTO estudante_inscricao (id_est, nome, conatcto, genero, email, bi, status, id_curso, id_periodo, codigo, nota, senha) VALUES (UUID(), :nome, :contacto, NULL, :email, :bi, 'Pendente', :id_curso, :id_periodo, :codigo, 0, :senha)");
                $stmt->execute([
                    ':nome' => $nome,
                    ':contacto' => $contacto,
                    ':email' => $email,
                    ':bi' => $bi,
                    ':id_curso' => $id_curso,
                    ':id_periodo' => $id_periodo,
                    ':codigo' => $codigo,
                    ':senha' => $senha_hash
                ]);
                $mensagem = "Estudante adicionado com sucesso!";
            }
        }
        
        // DELETE: Remover Utilizador
        elseif ($acao === 'apagar') {
            $id_apagar = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM {$tabela_atual} WHERE {$pk_atual} = :id");
            $stmt->execute([':id' => $id_apagar]);
            $mensagem = "Registo removido com sucesso!";
        }
        
        // UPDATE: Atualizar Utilizador
        elseif ($acao === 'editar') {
            $id_editar = $_POST['id'];
            $nome = trim($_POST['nome']);
            $email = trim(filter_var($_POST['email'], FILTER_SANITIZE_EMAIL));
            
            $stmt = $pdo->prepare("UPDATE {$tabela_atual} SET nome = :nome, email = :email WHERE {$pk_atual} = :id");
            $stmt->execute([':nome' => $nome, ':email' => $email, ':id' => $id_editar]);
            $mensagem = "Registo atualizado com sucesso!";
        }
    } catch (PDOException $e) {
        $mensagem = "Erro na operação: Ocorreu um problema ao processar os dados.";
        $mensagem_tipo = 'error';
        error_log($e->getMessage());
    } catch (Exception $e) {
        $mensagem = $e->getMessage();
        $mensagem_tipo = 'error';
    }
}

// 5. READ: Obter dados e estatísticas
$total_administradores = $pdo->query("SELECT COUNT(*) FROM admin_user")->fetchColumn();
$total_estudantes = $pdo->query("SELECT COUNT(*) FROM estudante_inscricao")->fetchColumn();
$total_professores = $pdo->query("SELECT COUNT(*) FROM professor")->fetchColumn();
$total_funcionarios = $pdo->query("SELECT COUNT(*) FROM funcionario")->fetchColumn();

$list_columns = [
    'admin_user' => 'id_user as id, nome, email, NULL as status',
    'estudante_inscricao' => 'id_est as id, nome, email, status',
    'professor' => 'id_professor as id, nome, email, status',
    'funcionario' => 'id_func as id, nome, email, status'
];

$stmt_dados = $pdo->query("SELECT {$list_columns[$tabela_atual]} FROM {$tabela_atual} LIMIT 100");
$dados = $stmt_dados->fetchAll();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>SISA | Gestão Segura de Utilizadores</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* CSS Moderno e Modular */
        :root { --primary-color: #002b5e; --success: #28a745; --danger: #dc3545; --bg: #f4f6f9; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; display: flex; margin: 0; background: var(--bg); }
        .sidebar { width: 250px; background: var(--primary-color); color: white; min-height: 100vh; padding: 20px; box-sizing: border-box; }
        .sidebar a { color: white; text-decoration: none; display: block; padding: 10px 0; opacity: 0.8; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { opacity: 1; font-weight: bold; }
        .main-content { flex: 1; padding: 30px; box-sizing: border-box; max-width: calc(100vw - 250px); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); margin-bottom: 20px; }
        .btn { padding: 8px 12px; border-radius: 5px; cursor: pointer; border: none; color: white; text-decoration: none; display: inline-block; }
        .btn-success { background: var(--success); }
        .btn-danger { background: var(--danger); }
        .alert { padding: 15px; margin-bottom: 20px; border-radius: 4px; color: #155724; border: 1px solid transparent; }
        .alert-success { background: #d4edda; border-color: #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border-color: #f5c6cb; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
        .modal { display: none; background: rgba(0,0,0,0.5); position: fixed; top: 0; left: 0; width: 100%; height: 100%; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 25px; border-radius: 8px; width: 400px; max-width: 90%; }
        input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>SISA Admin</h2>
    <hr style="border-color: rgba(255,255,255,0.1);">
    <nav>
        <a href="?aba=administradores" class="<?= $aba === 'administradores' ? 'active' : '' ?>"><i class="fas fa-user-shield"></i> Administradores</a>
        <a href="?aba=estudantes" class="<?= $aba === 'estudantes' ? 'active' : '' ?>"><i class="fas fa-user-graduate"></i> Estudantes</a>
        <a href="?aba=professores" class="<?= $aba === 'professores' ? 'active' : '' ?>"><i class="fas fa-chalkboard-teacher"></i> Professores</a>
        <a href="?aba=funcionarios" class="<?= $aba === 'funcionarios' ? 'active' : '' ?>"><i class="fas fa-user-tie"></i> Funcionários</a>
    </nav>
</div>

<div class="main-content">
    <?php if ($mensagem): ?>
        <div class="alert <?= $mensagem_tipo === 'error' ? 'alert-error' : 'alert-success' ?>"><?= htmlspecialchars($mensagem) ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="card"><h4>Administradores</h4><p><?= $total_administradores ?> registados</p></div>
        <div class="card"><h4>Estudantes</h4><p><?= $total_estudantes ?> registados</p></div>
        <div class="card"><h4>Professores</h4><p><?= $total_professores ?> registados</p></div>
        <div class="card"><h4>Funcionários</h4><p><?= $total_funcionarios ?> registados</p></div>
    </div>

    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h3>Gestão de <?= ucfirst($aba) ?></h3>
            <button onclick="abrirModal('modalAdicionar')" class="btn btn-success"><i class="fas fa-plus"></i> Novo Registo</button>
        </div>

        <table>
            <thead>
                <tr><th>Nome</th><th>E-mail</th><th>Status</th><th>Ações</th></tr>
            </thead>
            <tbody>
                <?php foreach($dados as $item): ?>
                <tr>
                    <!-- XSS Protection: htmlspecialchars em TODO o output -->
                    <td><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($item['email'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($item['status'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <button onclick="prepararEdicao('<?= htmlspecialchars($item['id']) ?>', '<?= htmlspecialchars($item['nome'], ENT_QUOTES) ?>', '<?= htmlspecialchars($item['email'], ENT_QUOTES) ?>')" class="btn" style="background:#ffc107; color:#000;"><i class="fas fa-edit"></i></button>
                        
                        <!-- Formulário inline para Apagar via POST (Prevenção CSRF) -->
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Tem a certeza que deseja apagar este registo?');">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="acao" value="apagar">
                            <input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>">
                            <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Adicionar -->
<div id="modalAdicionar" class="modal">
    <div class="modal-content">
        <h3>Adicionar <?= ucfirst($aba) ?></h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="acao" value="adicionar">
            <?php if ($aba === 'administradores'): ?>
                <input type="text" name="nome" placeholder="Nome Completo" required>
                <input type="email" name="email" placeholder="E-mail" required>
                <input type="password" name="senha" placeholder="Senha Provisória" required>
            <?php elseif ($aba === 'estudantes'): ?>
                <input type="text" name="nome" placeholder="Nome Completo" required>
                <input type="email" name="email" placeholder="E-mail Institucional" required>
                <input type="password" name="senha" placeholder="Senha Provisória" required>
                <input type="text" name="contacto" placeholder="Contacto (telefone)" required>
                <input type="text" name="bi" placeholder="BI / Documento de Identificação" required>
                <input type="number" name="codigo" placeholder="Código do Estudante" min="0" value="0" required>
                <select name="id_curso" required>
                    <option value="">Selecionar Curso</option>
                    <?php foreach ($cursos as $curso): ?>
                        <option value="<?= htmlspecialchars($curso['id_curso']) ?>"><?= htmlspecialchars($curso['curso']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="id_periodo" required>
                    <option value="">Selecionar Período</option>
                    <?php foreach ($periodos as $periodo): ?>
                        <option value="<?= htmlspecialchars($periodo['id_periodo']) ?>"><?= htmlspecialchars($periodo['periodo']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ($aba === 'funcionarios'): ?>
                <input type="text" name="nome" placeholder="Nome Completo" required>
                <input type="email" name="email" placeholder="E-mail" required>
                <input type="password" name="senha" placeholder="Senha Provisória" required>
                <input type="text" name="contacto" placeholder="Contacto" required>
                <input type="text" name="bi" placeholder="BI / Documento de Identificação" required>
                <input type="text" name="codigo" placeholder="Código do Funcionário" value="0" required>
                <select name="id_user" required>
                    <option value="">Selecionar Utilizador Admin</option>
                    <?php foreach ($admin_users as $admin): ?>
                        <option value="<?= htmlspecialchars($admin['id_user']) ?>"><?= htmlspecialchars($admin['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="id_cargo" required>
                    <option value="">Selecionar Cargo</option>
                    <?php foreach ($cargos as $cargo): ?>
                        <option value="<?= htmlspecialchars($cargo['id_cargo']) ?>"><?= htmlspecialchars($cargo['cargo']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php elseif ($aba === 'professores'): ?>
                <input type="text" name="nome" placeholder="Nome Completo" required>
                <input type="email" name="email" placeholder="E-mail" required>
                <input type="password" name="senha" placeholder="Senha Provisória" required>
                <select name="genero" required>
                    <option value="Masculino">Masculino</option>
                    <option value="Feminino">Feminino</option>
                </select>
                <input type="text" name="nacionalidade" placeholder="Nacionalidade" required>
                <input type="text" name="nomepai" placeholder="Nome do Pai" required>
                <input type="text" name="nomemae" placeholder="Nome da Mãe" required>
                <input type="text" name="bi" placeholder="BI / Documento de Identificação" required>
                <input type="text" name="contacto" placeholder="Contacto" required>
                <input type="text" name="whatsapp" placeholder="WhatsApp" required>
                <input type="text" name="contactoemergencia" placeholder="Contacto de Emergência" required>
                <input type="number" name="anoexperienca" placeholder="Anos de Experiência" min="0" value="0" required>
                <input type="text" name="titulacao" placeholder="Titulação" required>
                <input type="text" name="iban" placeholder="IBAN" required>
                <input type="text" name="tiposangue" placeholder="Tipo Sanguíneo" required>
                <input type="number" name="codigo" placeholder="Código do Professor" min="0" value="0" required>
                <input type="text" name="estadocivil" placeholder="Estado Civil" required>
                <select name="id_contrato" required>
                    <option value="">Selecionar Contrato</option>
                    <?php foreach ($contratos as $contrato): ?>
                        <option value="<?= htmlspecialchars($contrato['id_contrato']) ?>"><?= htmlspecialchars($contrato['contrato']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="id_user" required>
                    <option value="">Selecionar Utilizador Admin</option>
                    <?php foreach ($admin_users as $admin): ?>
                        <option value="<?= htmlspecialchars($admin['id_user']) ?>"><?= htmlspecialchars($admin['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <p>Tipo de registo inválido.</p>
            <?php endif; ?>
            <button type="button" class="btn btn-danger" onclick="fecharModal('modalAdicionar')">Cancelar</button>
            <?php if ($aba !== 'professores'): ?>
                <button type="submit" class="btn btn-success">Guardar</button>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Modal Editar -->
<div id="modalEditar" class="modal">
    <div class="modal-content">
        <h3>Editar <?= ucfirst($aba) ?></h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="acao" value="editar">
            <input type="hidden" name="id" id="edit_id">
            <input type="text" name="nome" id="edit_nome" required>
            <input type="email" name="email" id="edit_email" required>
            <button type="button" class="btn btn-danger" onclick="fecharModal('modalEditar')">Cancelar</button>
            <button type="submit" class="btn btn-success">Atualizar</button>
        </form>
    </div>
</div>

<script>
    function abrirModal(id) {
        document.getElementById(id).style.display = 'flex';
    }
    function fecharModal(id) {
        document.getElementById(id).style.display = 'none';
    }
    function prepararEdicao(id, nome, email) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nome').value = nome;
        document.getElementById('edit_email').value = email;
        abrirModal('modalEditar');
    }
    // Fechar modais ao clicar fora
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = "none";
        }
    }
</script>
</body>
</html>