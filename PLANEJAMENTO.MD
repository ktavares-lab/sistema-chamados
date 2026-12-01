# Planejamento do Sistema Seguro de Chamados

## 1. Visão geral

O projeto consiste em um MVP de sistema interno de chamados de suporte técnico, desenvolvido em PHP e MySQL. A aplicação terá dois perfis de acesso: funcionário e administrador. O foco principal será o funcionamento correto, a segurança no back-end e a possibilidade de demonstrar os testes realizados.

## 2. Escopo do MVP

### Funcionário

- Cadastrar-se com nome, e-mail, senha e confirmação de senha.
- Realizar login e logout.
- Abrir chamados.
- Visualizar somente os próprios chamados.
- Editar e excluir somente chamados próprios com status pendente.
- Consultar chamados em atendimento ou resolvidos.
- Acompanhar os totais de chamados por status.

### Administrador

- Realizar login e logout.
- Visualizar todos os chamados.
- Identificar o autor de cada chamado.
- Alterar o status conforme o fluxo definido.
- Registrar uma resposta no chamado.
- Excluir qualquer chamado.
- Acompanhar os totais gerais por status.

### Fora do escopo inicial

Os itens abaixo somente serão implementados se todos os requisitos obrigatórios estiverem concluídos e testados:

- Bloqueio temporário após tentativas inválidas de login.
- Registro de auditoria.
- Expiração da sessão por inatividade.
- Pesquisa e filtragem.
- Paginação.
- Testes automatizados.
- Interface visual avançada.

## 3. Requisitos funcionais interpretados

### RF01 — Cadastro de usuários

O cadastro público aceitará nome, e-mail, senha e confirmação de senha. O e-mail será único. O perfil não será escolhido pelo usuário: todo cadastro público será gravado como funcionário. O administrador será criado pelo script de inicialização.

### RF02 — Autenticação

O login validará e-mail e senha, criará uma sessão autenticada e direcionará o usuário ao painel. O logout eliminará a sessão e impedirá novo acesso às páginas privadas sem autenticação.

### RF03 — Gerenciamento de chamados

Cada chamado conterá título, descrição, categoria, prioridade, status, resposta administrativa, datas e identificação do autor. O funcionário administrará apenas os próprios chamados, respeitando o status. O administrador poderá administrar todos.

### RF04 — Fluxo de atendimento

Todo chamado será criado como pendente. Apenas o administrador poderá alterar o status. O fluxo permitido será:

1. Pendente.
2. Em atendimento.
3. Resolvido.

O funcionário poderá editar ou excluir somente chamados próprios e pendentes. Nos demais estados, poderá apenas consultar.

### RF05 — Painel de acompanhamento

O painel exibirá as quantidades de chamados pendentes, em atendimento e resolvidos. Para funcionários, os indicadores considerarão somente seus chamados. Para administradores, considerarão todos os registros.

## 4. Requisitos de segurança interpretados

- **RS01 — Senhas:** armazenamento com `password_hash()` e validação com `password_verify()`.
- **RS02 — Páginas privadas:** verificação da sessão em todas as páginas protegidas.
- **RS03 — Permissões:** conferência do perfil no back-end antes de operações administrativas.
- **RS04 — SQL Injection:** PDO e prepared statements em consultas com dados externos.
- **RS05 — XSS:** escape da saída com `htmlspecialchars()`.
- **RS06 — IDOR:** verificação do proprietário e do status antes de consultar, editar ou excluir como funcionário.
- **RS07 — CSRF:** token obrigatório nas requisições que alteram dados.
- **RS08 — Sessão:** regeneração do ID após login e destruição da sessão no logout.
- **RS09 — Validação:** validação obrigatória no servidor, independentemente do HTML.
- **RS10 — Privilégios:** o cadastro público ignorará qualquer perfil enviado pela requisição e gravará sempre funcionário.

## 5. Arquitetura escolhida

Será utilizada uma arquitetura simples, organizada por responsabilidade, com PHP puro, MySQL, PDO, sessões e páginas renderizadas no servidor. A escolha reduz o tempo de configuração e facilita explicar o funcionamento durante a avaliação.

### Organização prevista

```text
sistema-chamados/
├── auth/
│   ├── cadastro.php
│   ├── login.php
│   └── logout.php
├── config/
│   ├── database.php
│   └── session.php
├── database/
│   ├── schema.sql
│   └── seed.php
├── includes/
│   ├── auth.php
│   ├── csrf.php
│   ├── functions.php
│   ├── header.php
│   └── footer.php
├── tickets/
│   ├── criar.php
│   ├── editar.php
│   ├── excluir.php
│   ├── visualizar.php
│   └── atualizar_status.php
├── index.php
├── painel.php
├── PLANEJAMENTO.md
├── PROMPTS.md
├── README.md
├── SEGURANCA.md
└── TESTES.md
```

### Responsabilidades

- `config/`: conexão com o banco e configuração da sessão.
- `includes/`: funções compartilhadas de autenticação, autorização, CSRF, validação e escape.
- `auth/`: cadastro, login e logout.
- `tickets/`: operações relacionadas aos chamados.
- `database/`: criação do banco e dados iniciais fictícios.
- `painel.php`: indicadores e listagem permitida para o usuário autenticado.

## 6. Backlog técnico priorizado

### Prioridade 1 — Base do projeto

1. Criar a estrutura de pastas.
2. Criar o banco e as tabelas `users` e `tickets`.
3. Criar dados iniciais de Roberto, Carlos e Mariana.
4. Configurar PDO e sessões.

**Dependência:** nenhuma.

### Prioridade 2 — Autenticação

1. Implementar cadastro seguro de funcionários.
2. Implementar login com verificação da senha.
3. Implementar proteção das páginas privadas.
4. Implementar autorização por perfil.
5. Implementar logout seguro.

**Dependência:** banco de dados e configuração de sessão.

### Prioridade 3 — Chamados do funcionário

1. Criar chamado como pendente.
2. Listar somente os chamados do usuário autenticado.
3. Visualizar um chamado próprio.
4. Editar chamado próprio e pendente.
5. Excluir chamado próprio e pendente.

**Dependência:** autenticação, autorização, banco e proteção CSRF.

### Prioridade 4 — Administração

1. Listar todos os chamados e seus autores.
2. Visualizar qualquer chamado.
3. Alterar o status respeitando o fluxo.
4. Registrar resposta.
5. Excluir qualquer chamado.

**Dependência:** autenticação e autorização administrativa.

### Prioridade 5 — Painel

1. Calcular totais por status.
2. Restringir os dados conforme o perfil.
3. Exibir listagem resumida dos chamados permitidos.

**Dependência:** CRUD e controle de acesso.

### Prioridade 6 — Auditoria e entrega

1. Executar os 12 testes obrigatórios.
2. Corrigir falhas e repetir os testes afetados.
3. Preencher `TESTES.md` e `SEGURANCA.md` com resultados reais.
4. Finalizar `README.md` e `PROMPTS.md`.
5. Conferir se não existem credenciais reais ou arquivos sensíveis no Git.

**Dependência:** aplicação funcional.

## 7. Critérios de aceitação

- O cadastro sempre cria um funcionário, mesmo se a requisição for manipulada.
- E-mails duplicados são rejeitados no servidor e no banco.
- Senhas não aparecem em texto puro no banco.
- Login inválido não cria sessão autenticada.
- Páginas privadas bloqueiam usuários não autenticados.
- Rotas administrativas bloqueiam funcionários.
- Funcionários visualizam apenas os próprios chamados.
- Funcionários não alteram chamados de terceiros pela URL.
- Funcionários editam ou excluem somente chamados próprios e pendentes.
- Todo novo chamado começa como pendente.
- Somente o administrador altera status e registra resposta.
- Consultas utilizam PDO e prepared statements.
- Conteúdo fornecido pelo usuário é escapado antes de ser exibido.
- Operações de alteração exigem token CSRF válido.
- O ID da sessão é regenerado após o login.
- O logout invalida a sessão.
- Os indicadores do painel são calculados a partir do banco e respeitam o perfil.
- Os 12 testes obrigatórios têm resultado registrado em `TESTES.md`.

## 8. Decisões e justificativas

- **PHP puro:** evita custos de configuração de framework dentro do limite de tempo.
- **MySQL:** atende ao requisito da atividade e permite integridade relacional.
- **PDO:** oferece prepared statements e uma interface consistente de acesso ao banco.
- **Sessões no servidor:** permitem identificar o usuário autenticado sem confiar em campos enviados pelo navegador.
- **Autorização centralizada em `includes/auth.php`:** reduz repetição e o risco de uma página esquecer a checagem de acesso.
- **CSRF centralizado em `includes/csrf.php`:** padroniza geração e validação de tokens.
- **Validação e regras no back-end:** a interface pode ser manipulada, portanto o servidor será a fonte de autoridade.
- **Interface simples:** segurança, CRUD e evidências de teste têm prioridade sobre sofisticação visual.

## 9. Plano de execução em 120 minutos

- **00–10 min:** planejamento, estrutura e primeiro commit.
- **10–25 min:** modelagem, scripts e dados iniciais.
- **25–50 min:** cadastro, login, logout e sessão.
- **50–80 min:** CRUD, painel e permissões.
- **80–105 min:** auditoria de segurança e correções.
- **105–120 min:** validação final, documentação e commits.

## 10. Definição de pronto do MVP

O MVP estará pronto quando os dois perfis conseguirem executar apenas as ações permitidas, todas as verificações relevantes ocorrerem no back-end, os requisitos RS01 a RS10 estiverem implementados e os 12 testes obrigatórios tiverem sido executados e documentados.


## 11. Modelagem do banco de dados

O banco de dados utiliza as tabelas `users` e `tickets`, relacionadas
na proporção de um para muitos. Um usuário pode abrir vários chamados,
mas cada chamado possui somente um autor.

As chaves primárias utilizam `INT UNSIGNED AUTO_INCREMENT`, pois os
identificadores não precisam aceitar números negativos e devem ser
gerados automaticamente.

O campo `email` utiliza `VARCHAR(150)` e a restrição `UNIQUE` para
impedir o cadastro de duas contas com o mesmo endereço.

O campo `password_hash` utiliza `VARCHAR(255)`, fornecendo espaço
suficiente para os hashes produzidos por `password_hash()` com
`PASSWORD_DEFAULT`.

O campo `perfil` utiliza `ENUM` para aceitar somente os valores
`funcionario` e `administrador`. O valor padrão é `funcionario`,
diminuindo o risco de escalonamento acidental de privilégios.

Os campos `categoria`, `prioridade` e `status` também utilizam `ENUM`
para impedir o armazenamento de valores fora das opções previstas
pelos requisitos.

Todo chamado recebe `pendente` como status padrão. A aplicação também
deverá definir esse valor no servidor, sem confiar em um status enviado
pelo formulário do funcionário.

A chave estrangeira `tickets.user_id` referencia `users.id`. A opção
`ON DELETE RESTRICT` impede a exclusão de um usuário que ainda possua
chamados, preservando a identificação do autor e a integridade dos
dados.

O banco utiliza `utf8mb4` para armazenar corretamente acentos e outros
caracteres Unicode.

O script `seed.php` utiliza PDO, prepared statements, transação e
`password_hash()`. Assim, as senhas são armazenadas somente na forma
de hash e todas as inserções são canceladas caso alguma operação falhe.