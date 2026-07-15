# Relatório do Pacote de Gestão de Users

## 1. Visão Geral
Este pacote implementa o fluxo de autenticação e gestão de utilizadores do sistema SISA, com suporte a múltiplos perfis: administrador, estudante, professor e funcionário. A estrutura principal está concentrada nos arquivos de login, logout, conexão à base de dados e no painel administrativo.

## 2. Arquivos Principais
- [login.php](login.php): autenticação central, com validação de credenciais por perfil e redirecionamento para o painel adequado.
- [logout.php](logout.php): encerramento seguro da sessão.
- [conexao.php](conexao.php): configuração da ligação PDO ao banco de dados.
- [painel_admin.php](painel_admin.php): painel central para gerir administradores, estudantes, professores e funcionários.

## 3. Funcionalidades Implementadas
### 3.1 Autenticação e Acesso
- Login multi-perfil com verificação de e-mail e senha.
- Diferenciação entre utilizadores com base no tipo de conta.
- Criação de sessão com os dados essenciais: id do utilizador e perfil.
- Redirecionamento automático para o painel correto.

### 3.2 Gestão de Utilizadores
- Painel administrativo para criar, listar, editar e apagar registos.
- Suporte a quatro entidades:
  - Administradores
  - Estudantes
  - Professores
  - Funcionários
- Criação de contas com senha protegida por hash.


## 4. Segurança Presente
- Uso de password_hash() para proteção das senhas.
- Uso de password_verify() no login.
- Sessões iniciadas e destruídas corretamente.
- Limpeza de variáveis de sessão no logout.
- Proteção de rotas por perfil.
- Uso de token CSRF no painel administrativo.
- Sanitização de entradas e saída com htmlspecialchars.

## 5. Pontos Fortes
- Estrutura modular e fácil de seguir.
- Separação clara entre autenticação e gestão.
- Painel administrativo com operações CRUD básicas.
- Suporte a múltiplos perfis com lógica de direcionamento personalizada.

## 6. Pontos de Atenção / Melhorias
- Alguns arquivos na pasta [Lixo](Lixo) parecem ser versões antigas ou testes e podem confundir a manutenção futura.
- O painel administrativo tem várias operações de inserção que poderiam ser refinadas com validações mais fortes e mensagens de erro mais detalhadas.
- Há referências a [painel_geral.php](painel_geral.php), mas o arquivo não aparece no contexto atual; isso merece confirmação.
- O fluxo de estudantes e o painel administrativo poderiam ser unificados para reduzir duplicação de código.

## 7. Conclusão
O pacote de gestão de users está funcional e cobre os principais cenários de autenticação, criação de contas e gestão administrativa. O ponto mais forte é a estrutura inicial de controlo de acessos e o painel de administração. O principal trabalho futuro é reforçar a segurança, limpar componentes antigos e consolidar a lógica para evitar divergências.
