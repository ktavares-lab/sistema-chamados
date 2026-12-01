# Segurança da Aplicação

## Medidas implementadas

- **Senhas:** armazenadas com `password_hash()` e verificadas com `password_verify()`.
- **Páginas privadas:** protegidas pela validação da sessão no back-end.
- **Autorização:** o perfil do usuário é conferido antes das operações administrativas.
- **SQL Injection:** consultas executadas com PDO e prepared statements.
- **XSS:** dados exibidos são escapados com `htmlspecialchars()`.
- **IDOR:** funcionários só acessam chamados cujo `user_id` corresponda ao usuário autenticado.
- **CSRF:** operações que alteram dados exigem token válido.
- **Sessão:** o ID é regenerado após o login.
- **Logout:** dados, cookie e sessão são destruídos.
- **Validação:** campos são validados no servidor.
- **Privilégios:** cadastros públicos recebem sempre o perfil `funcionario`.

## Regras de autorização

### Funcionário

- Visualiza somente os próprios chamados.
- Abre chamados sempre com status `pendente`.
- Edita e exclui somente chamados próprios e pendentes.
- Não altera status nem registra resposta administrativa.

### Administrador

- Visualiza todos os chamados e respectivos autores.
- Altera o status conforme o fluxo:
  `pendente → em_atendimento → resolvido`.
- Registra respostas.
- Exclui qualquer chamado.

## Arquivos principais

- `includes/auth.php`: autenticação e autorização.
- `includes/csrf.php`: geração e validação de tokens.
- `config/session.php`: configuração segura da sessão.
- `config/database.php`: conexão PDO.
- `auth/login.php`: validação de credenciais.
- `auth/logout.php`: encerramento da sessão.
- `tickets/visualizar.php`: proteção contra IDOR.
- `tickets/editar.php`: valida proprietário e status.
- `tickets/excluir.php`: valida permissão antes da exclusão.
- `tickets/atualizar_status.php`: exige administrador.

## Auditoria

Foram executados os 12 testes obrigatórios descritos em `TESTES.md`.
Todos foram aprovados.

Durante a revisão, o botão de exclusão foi ajustado para aparecer ao
funcionário somente em chamados pendentes. A segurança, entretanto,
continua sendo validada no back-end.

Nenhuma vulnerabilidade que permitisse contornar as permissões foi
identificada durante os testes realizados.