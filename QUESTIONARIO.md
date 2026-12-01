# Validação Individual da Aprendizagem

## 1. Qual é a diferença entre autenticação e autorização?

Autenticação é o processo de confirmar a identidade do usuário, por
exemplo, verificando e-mail e senha no login.

Autorização determina quais operações o usuário autenticado pode
realizar. No sistema, um funcionário não pode alterar o status dos
chamados, enquanto um administrador pode.

## 2. Por que as senhas não devem ser armazenadas em texto puro?

Porque qualquer pessoa que consiga acessar ou copiar o banco de dados
teria acesso imediato às senhas dos usuários. Além disso, muitos
usuários reutilizam senhas em outros serviços.

O sistema armazena somente hashes produzidos por `password_hash()`.

## 3. Qual é a diferença entre hashing e criptografia?

Hashing é um processo unidirecional. A senha original não deve ser
recuperada a partir do hash. No login, `password_verify()` compara a
senha informada com o hash armazenado.

Criptografia é reversível quando se possui a chave correta. Por isso,
senhas devem ser protegidas com hashing, e não com criptografia
reversível.

## 4. Como o sistema identifica o usuário autenticado?

Depois do login, o sistema armazena na sessão o ID, nome, e-mail e
perfil do usuário:

- `$_SESSION['usuario_id']`
- `$_SESSION['usuario_nome']`
- `$_SESSION['usuario_email']`
- `$_SESSION['usuario_perfil']`

As páginas protegidas utilizam essas informações para identificar o
usuário e aplicar as permissões.

## 5. Em qual arquivo é realizada a verificação das permissões?

A verificação geral está centralizada em `includes/auth.php`, por meio
das funções `exigirLogin()` e `exigirAdministrador()`.

As regras específicas também são verificadas nas próprias operações:

- `tickets/visualizar.php`: verifica o proprietário do chamado;
- `tickets/editar.php`: verifica proprietário e status pendente;
- `tickets/excluir.php`: verifica perfil, proprietário e status;
- `tickets/atualizar_status.php`: exige administrador.

## 6. Por que ocultar um botão não impede uma operação indevida?

Porque o usuário pode alterar o HTML, manipular a URL ou enviar uma
requisição manual usando as ferramentas do navegador.

Por isso, o sistema verifica novamente a permissão no back-end antes
de executar qualquer operação. Ocultar o botão serve apenas para
melhorar a interface.

## 7. O que acontece se um funcionário alterar o ID de um chamado na URL?

O sistema consulta o chamado usando simultaneamente o ID informado e
o `user_id` da sessão.

Se o chamado pertencer a outro funcionário, a consulta não retorna o
registro e o sistema apresenta `Chamado não encontrado ou acesso
negado.`

Essa verificação protege a aplicação contra IDOR.

## 8. Como prepared statements ajudam a prevenir SQL Injection?

Prepared statements mantêm separadas a estrutura da consulta SQL e as
informações fornecidas pelo usuário.

Assim, uma entrada como `' OR 1=1 --` é tratada como texto, e não como
parte do comando SQL. O projeto utiliza PDO, `prepare()` e `execute()`
com parâmetros vinculados.

## 9. Qual é a finalidade de um token CSRF?

O token CSRF comprova que a requisição foi originada por um formulário
gerado durante a sessão do usuário.

O sistema gera o token com `random_bytes()`, armazena o valor na sessão
e realiza a comparação com `hash_equals()`. Requisições de alteração
sem token válido são rejeitadas.

## 10. Como a aplicação impede que um funcionário se torne administrador?

O formulário público não permite escolher perfil. Além disso, o
back-end ignora qualquer campo `perfil` recebido e define sempre:

`$perfil = 'funcionario';`

O administrador Roberto é criado previamente pelo script de
inicialização do banco.

## 11. Por que a validação de formulários no front-end não é suficiente?

Porque atributos HTML como `required`, `maxlength` e os valores de um
`select` podem ser alterados ou removidos no navegador.

Por isso, o sistema valida novamente no servidor campos obrigatórios,
tamanhos, e-mail, categoria, prioridade, status, perfil e permissão
antes de acessar o banco de dados.

## 12. Como você garante que o logout encerra a sessão?

O logout:

1. aceita somente uma requisição `POST`;
2. valida o token CSRF;
3. limpa o conteúdo de `$_SESSION`;
4. remove o cookie que armazena o ID da sessão;
5. executa `session_destroy()`;
6. redireciona para o login.

Após o logout, uma nova tentativa de acessar `painel.php` exige outra
autenticação.

## 13. Qual vulnerabilidade a IA identificou durante a auditoria?

A revisão identificou que o botão de exclusão aparecia para o
funcionário mesmo quando o chamado não estava pendente.

Isso não permitia uma exclusão indevida, porque `tickets/excluir.php`
já verificava o proprietário e o status no servidor. Mesmo assim, a
interface foi corrigida para mostrar o botão somente quando a operação
é permitida.

Portanto, foi encontrada uma inconsistência de interface, e não uma
falha que permitisse contornar a autorização.

## 14. Qual decisão sugerida pela IA você precisou revisar ou modificar?

Os caminhos inicialmente sugeridos utilizavam `/projeto/`, mas a pasta
final da aplicação passou a se chamar `/sistema-chamados/`.

Por isso, os redirecionamentos, links e ações dos formulários foram
revisados para usar o caminho correto:

`/sistema-chamados/`

Também foi necessário manter as credenciais locais do banco em
`config/database.local.php` e adicionar esse arquivo ao `.gitignore`
para evitar o envio de dados locais ao repositório.

## 15. Como você demonstraria que o controle de acesso funciona corretamente?

Eu faria uma demonstração usando os três perfis de teste:

1. sem login, tentaria acessar `painel.php` e mostraria o
   redirecionamento;
2. como Carlos, tentaria abrir um chamado de Mariana alterando o ID;
3. como Carlos, tentaria editar um chamado em atendimento;
4. como Carlos, tentaria enviar uma alteração de status;
5. como Roberto, mostraria a visualização de todos os chamados;
6. como Roberto, alteraria o fluxo de pendente para em atendimento e
   depois para resolvido;
7. faria logout e tentaria acessar novamente uma página privada.

A demonstração comprovaria que as permissões são verificadas pelo
servidor, e não apenas pela interface.