# Sistema Seguro de Chamados

MVP de um sistema interno para gerenciamento de chamados de suporte técnico, desenvolvido em PHP e MySQL.

A aplicação possui autenticação, autorização por perfil, gerenciamento de chamados e proteções básicas contra vulnerabilidades web.

## Funcionalidades

### Funcionário

- Cadastrar uma conta.
- Realizar login e logout.
- Abrir chamados.
- Visualizar somente os próprios chamados.
- Editar e excluir chamados próprios com status pendente.
- Acompanhar o status e a resposta do administrador.
- Visualizar indicadores dos próprios chamados.

### Administrador

- Realizar login e logout.
- Visualizar todos os chamados.
- Identificar o autor de cada chamado.
- Registrar uma resposta.
- Alterar o status do chamado.
- Excluir qualquer chamado.
- Visualizar indicadores gerais.

## Fluxo dos chamados

```text
Pendente → Em atendimento → Resolvido
```

Todo chamado é criado como pendente.

Somente o administrador pode alterar o status. O funcionário pode editar ou excluir um chamado somente enquanto ele estiver pendente.

## Tecnologias

- PHP 8
- MySQL
- Apache
- PDO
- HTML
- XAMPP
- Git

## Estrutura principal

```text
sistema-chamados/
├── auth/
│   ├── cadastro.php
│   ├── login.php
│   └── logout.php
├── config/
│   ├── database.example.php
│   ├── database.php
│   └── session.php
├── database/
│   ├── schema.sql
│   └── seed.php
├── includes/
│   ├── auth.php
│   ├── csrf.php
│   └── functions.php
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
├── QUESTIONARIO.md
├── SEGURANCA.md
├── TESTES.md
└── README.md
```

O arquivo `config/database.local.php` não aparece nessa estrutura porque contém a configuração local e deve ser ignorado pelo Git.

## Requisitos para execução

- XAMPP com Apache, PHP 8 e MySQL.
- Extensões PHP `pdo` e `pdo_mysql` habilitadas.
- Git, caso seja necessário clonar ou versionar o projeto.

## Instalação

### 1. Colocar o projeto no XAMPP

A pasta do projeto deve estar em:

```text
C:\xampp\htdocs\sistema-chamados
```

### 2. Iniciar os serviços

Abra o painel do XAMPP e inicie:

- Apache;
- MySQL.

### 3. Criar o banco de dados

No terminal, a partir da pasta do projeto, execute:

```bat
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
```

Caso o usuário `root` tenha senha:

```bat
C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
```

Também é possível importar `database/schema.sql` pelo phpMyAdmin:

1. Abra `http://localhost/phpmyadmin`;
2. selecione a opção **Importar**;
3. escolha `database/schema.sql`;
4. execute a importação.

### 4. Configurar a conexão local

Copie:

```text
config/database.example.php
```

e salve a cópia como:

```text
config/database.local.php
```

Configuração padrão do XAMPP:

```php
<?php

declare(strict_types=1);

return [
    'host' => 'localhost',
    'port' => '3306',
    'dbname' => 'sistema_chamados',
    'username' => 'root',
    'password' => ''
];
```

Se o MySQL possuir senha, altere apenas o campo `password`.

O arquivo `database.local.php` está listado no `.gitignore` e não deve ser enviado ao repositório.

### 5. Inserir os dados iniciais

Execute:

```bat
C:\xampp\php\php.exe database\seed.php
```

Resultado esperado:

```text
Dados iniciais inseridos com sucesso.
```

### 6. Abrir a aplicação

Acesse:

```text
http://localhost/sistema-chamados/
```

## Usuários fictícios

### Administrador

```text
Nome: Roberto
E-mail: roberto@exemplo.com
Senha: Admin@123
Perfil: administrador
```

### Funcionário

```text
Nome: Carlos
E-mail: carlos@exemplo.com
Senha: Carlos@123
Perfil: funcionario
```

### Funcionária

```text
Nome: Mariana
E-mail: mariana@exemplo.com
Senha: Mariana@123
Perfil: funcionario
```

Essas credenciais são fictícias e devem ser utilizadas somente no ambiente local de demonstração.

## Segurança implementada

- Senhas protegidas com `password_hash()`.
- Login validado com `password_verify()`.
- Conexão com PDO.
- Prepared statements contra SQL Injection.
- Escape de saída contra XSS.
- Tokens CSRF nas operações que alteram dados.
- Verificação de sessão nas páginas privadas.
- Autorização por perfil no back-end.
- Verificação da propriedade dos chamados contra IDOR.
- Regeneração do ID da sessão após o login.
- Destruição dos dados e do cookie no logout.
- Validação dos formulários no servidor.
- Cadastro público sempre definido como funcionário.

Mais detalhes estão disponíveis em `SEGURANCA.md`.

## Testes

Foram executados os 12 testes obrigatórios:

1. acesso sem autenticação;
2. credenciais inválidas;
3. armazenamento de senhas;
4. acesso a registros de terceiros;
5. escalonamento de privilégios;
6. acesso administrativo indevido;
7. manipulação de status;
8. SQL Injection;
9. Cross-Site Scripting;
10. CSRF;
11. restrição de edição e exclusão;
12. encerramento da sessão.

Resultado registrado:

```text
12 aprovados
0 reprovados
0 não testados
```

Os procedimentos e resultados observados estão em `TESTES.md`.

## Documentação

- `PLANEJAMENTO.md`: escopo, backlog, arquitetura e decisões técnicas.
- `SEGURANCA.md`: medidas de segurança e justificativas.
- `TESTES.md`: execução dos testes obrigatórios.
- `PROMPTS.md`: principais prompts usados durante o desenvolvimento.
- `QUESTIONARIO.md`: respostas da validação individual.
- `README.md`: instalação e execução do projeto.

## Decisões técnicas

PHP puro foi utilizado para reduzir o tempo de configuração e facilitar a explicação do código.

O acesso ao banco utiliza PDO e prepared statements. As regras de autenticação e autorização foram centralizadas para reduzir repetição e evitar verificações inconsistentes.

As permissões são verificadas no servidor. A ocultação de botões é apenas uma melhoria de interface e não é considerada uma proteção de segurança.

A interface foi mantida simples porque o funcionamento, a segurança e a validação possuem prioridade sobre a aparência visual.

## Limitações do MVP

Os seguintes recursos adicionais não foram implementados:

- bloqueio após tentativas inválidas;
- registro de auditoria;
- expiração por inatividade;
- pesquisa e filtros;
- paginação;
- testes automatizados.

Esses recursos não fazem parte do escopo obrigatório do MVP.

## Autor
Kaique Vieira Tavares
Projeto desenvolvido como atividade final da disciplina de Desenvolvimento Full Stack.