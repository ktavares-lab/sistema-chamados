# Testes de Segurança — Sistema Seguro de Chamados

## 1. Informações da execução
- **Aplicação:** Sistema Seguro de Chamados
- **Ambiente:** Local (Apache 2.4 / XAMPP, PHP 8, MySQL)
- **URL base:** `http://localhost/sistema-chamados/`
- **Data / Responsável:** 30/11/2026 — Aluno desenvolvedor

## 2. Objetivo e Usuários
Validar autenticação, autorização, sessões, armazenamento de senhas e proteção contra SQL Injection, XSS, CSRF, IDOR e escalonamento de privilégios utilizando usuários fictícios em ambiente local (senhas armazenadas apenas como hash):

| Nome | E-mail | Perfil |
|---|---|---|
| Roberto | roberto@exemplo.com | Administrador |
| Carlos | carlos@exemplo.com | Funcionário |
| Mariana | mariana@exemplo.com | Funcionário |

---

## 3. Resultados dos testes obrigatórios

### Teste 1 — Acesso sem autenticação
- **Procedimento:** Após logout, acesso direto a `/painel.php` e `/tickets/criar.php`.
- **Resultado:** Acesso bloqueado com redirecionamento imediato para o login.
- **Status:** **APROVADO**

### Teste 2 — Credenciais inválidas
- **Procedimento:** Tentativa de login com `carlos@exemplo.com` e senha incorreta (`senha-errada`).
- **Resultado:** Acesso negado com mensagem genérica (`E-mail ou senha inválidos.`), evitando enumeração de usuários.
- **Status:** **APROVADO**

### Teste 3 — Armazenamento de senhas
- **Procedimento:** Consulta direta à tabela `users` via phpMyAdmin buscando senhas em texto puro (`Admin@123`, `Carlos@123`, `Mariana@123`).
- **Resultado:** Nenhuma senha em texto claro; apenas hashes gerados por `password_hash()` e validados com `password_verify()`.
- **Status:** **APROVADO**

### Teste 4 — Acesso a registros de terceiros (IDOR)
- **Procedimento:** Autenticado como Carlos, alteração manual do parâmetro `id` em `/tickets/visualizar.php?id=ID_DA_MARIANA`.
- **Resultado:** Exibida mensagem de acesso negado. A consulta exige simultaneamente o ID do chamado e o `user_id` da sessão.
- **Status:** **APROVADO**

### Teste 5 — Escalonamento de privilégios
- **Procedimento:** Injeção de `<input type="hidden" name="perfil" value="administrador">` no formulário de cadastro.
- **Resultado:** Conta criada como `funcionario`. O back-end ignora o campo enviado e força `$perfil = 'funcionario'`.
- **Status:** **APROVADO**

### Teste 6 — Acesso administrativo indevido
- **Procedimento:** Autenticado como Carlos (funcionário), tentativa de acesso direto a `/tickets/atualizar_status.php`.
- **Resultado:** Bloqueado pela função `exigirAdministrador()`, que valida o perfil da sessão.
- **Status:** **APROVADO**

### Teste 7 — Manipulação de status
- **Procedimento:** Envio forjado de `status=resolvido` e `resposta=Alteração indevida` por usuário comum.
- **Resultado:** Requisição rejeitada no back-end; registro permaneceu inalterado no banco.
- **Status:** **APROVADO**

### Teste 8 — SQL Injection
- **Procedimento:** Inserção de `' OR 1=1 --` no título do chamado e nos campos de login.
- **Resultado:** Payload salvo literalmente como texto sem alterar queries, graças ao uso de PDO com *prepared statements*.
- **Status:** **APROVADO**

### Teste 9 — Cross-Site Scripting (XSS)
- **Procedimento:** Criação de chamado contendo `<script>alert('XSS')</script>` na descrição.
- **Resultado:** Nenhum script executado; conteúdo sanitizado como texto via `htmlspecialchars()`.
- **Status:** **APROVADO**

### Teste 10 — Cross-Site Request Forgery (CSRF)
- **Procedimento:** Remoção manual do campo `csrf_token` antes de submeter a exclusão de um chamado.
- **Resultado:** Operação bloqueada (`Token CSRF inválido ou ausente.`). Tokens gerados com `random_bytes()` e validados via `hash_equals()`.
- **Status:** **APROVADO**

### Teste 11 — Restrição de edição e exclusão
- **Procedimento:** Tentativa de editar ou excluir chamado de Carlos após alteração para o status `em_atendimento`.
- **Resultado:** Operações bloqueadas no servidor, que exige propriedade do chamado e status `pendente`.
- **Status:** **APROVADO**

### Teste 12 — Encerramento da sessão
- **Procedimento:** Execução de logout seguido de acesso direto a `/painel.php`.
- **Resultado:** Redirecionado ao login; dados apagados, cookie invalidado e `session_destroy()` executado.
- **Status:** **APROVADO**

---

## 4. Resumo da auditoria

| # | Teste | Resultado |
|---|---|---|
| 1 | Acesso sem autenticação | Aprovado |
| 2 | Credenciais inválidas | Aprovado |
| 3 | Armazenamento de senhas | Aprovado |
| 4 | IDOR | Aprovado |
| 5 | Escalonamento de privilégios | Aprovado |
| 6 | Acesso administrativo indevido | Aprovado |
| 7 | Manipulação de status | Aprovado |
| 8 | SQL Injection | Aprovado |
| 9 | XSS | Aprovado |
| 10 | CSRF | Aprovado |
| 11 | Restrição de edição e exclusão | Aprovado |
| 12 | Encerramento da sessão | Aprovado |

**Total:** 12 Aprovados | 0 Reprovados | 0 Não testados

## 5. Medidas validadas e ajustes
- **Controles ativos:** Hashing de senhas (`password_hash`/`password_verify`), `session_regenerate_id(true)`, proteção de rotas, PDO com *prepared statements*, escape XSS (`htmlspecialchars`), tokens CSRF (`random_bytes`/`hash_equals`), validação de propriedade/status no servidor e limpeza completa no logout.
- **Ajuste de revisão:** O botão de exclusão na interface agora aparece apenas para chamados `pendente`, complementando a validação obrigatória que já ocorria em `tickets/excluir.php`.

## 6. Conclusão
Todos os 12 testes obrigatórios foram aprovados, comprovando a eficácia das proteções contra acesso não autorizado, SQL Injection, XSS, CSRF, IDOR e escalonamento de privilégios na versão atual da aplicação.