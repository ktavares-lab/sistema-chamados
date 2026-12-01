# Prompts Utilizados

A inteligência artificial foi utilizada para planejamento, geração
incremental de código, revisão e documentação.

## 1. Planejamento

> Analise os requisitos da atividade e organize um backlog técnico
> priorizado para uma aplicação PHP e MySQL. Defina o MVP, a arquitetura,
> as dependências e os critérios de aceitação. Ainda não escreva código.

## 2. Banco de dados

> Proponha a modelagem relacional com as tabelas users e tickets.
> Gere o schema.sql e um seed.php com Roberto como administrador,
> Carlos e Mariana como funcionários e chamados distintos. Utilize
> password_hash() para as senhas.

## 3. Autenticação

> Implemente cadastro, login e logout com PDO, sessões, password_hash(),
> password_verify(), regeneração do ID da sessão e prevenção de
> escalonamento de privilégios.

## 4. CRUD e permissões

> Implemente o painel e o CRUD de chamados. Funcionários devem acessar
> somente os próprios chamados e editar ou excluir apenas os pendentes.
> Administradores devem visualizar todos, responder, alterar status e
> excluir chamados.

## 5. Segurança

> Revise a aplicação verificando SQL Injection, XSS, CSRF, IDOR,
> autenticação, autorização, sessão e escalonamento de privilégios.
> Indique testes locais para cada requisito.

## 6. Documentação

> Gere documentação curta e fiel ao que foi implementado e testado,
> incluindo instalação, segurança, testes e principais decisões técnicas.

## Decisões revisadas pelo desenvolvedor

- Os caminhos foram ajustados para `/sistema-chamados/`.
- As credenciais do banco foram movidas para um arquivo ignorado pelo Git.
- O cadastro foi configurado para sempre criar funcionários.
- O botão de exclusão foi ocultado para chamados não pendentes.
- Os resultados de segurança foram registrados somente após testes locais.

O código gerado foi revisado, executado e testado localmente antes da
entrega.