<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (estaAutenticado()) {
    redirecionar('/sistema-chamados/painel.php');
}

$erros = [];
$nome = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirTokenCsrf();

    $nome = trim((string) ($_POST['nome'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');
    $confirmacaoSenha = (string) (
        $_POST['confirmacao_senha'] ?? ''
    );

    if ($nome === '') {
        $erros[] = 'O nome é obrigatório.';
    } elseif (mb_strlen($nome) < 3) {
        $erros[] = 'O nome deve possuir pelo menos 3 caracteres.';
    } elseif (mb_strlen($nome) > 100) {
        $erros[] = 'O nome deve possuir no máximo 100 caracteres.';
    }

    if ($email === '') {
        $erros[] = 'O e-mail é obrigatório.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'Informe um endereço de e-mail válido.';
    } elseif (mb_strlen($email) > 150) {
        $erros[] = 'O e-mail deve possuir no máximo 150 caracteres.';
    }

    if ($senha === '') {
        $erros[] = 'A senha é obrigatória.';
    } elseif (strlen($senha) < 8) {
        $erros[] = 'A senha deve possuir pelo menos 8 caracteres.';
    } elseif (strlen($senha) > 72) {
        $erros[] = 'A senha deve possuir no máximo 72 caracteres.';
    }

    if ($senha !== $confirmacaoSenha) {
        $erros[] = 'A confirmação da senha não corresponde.';
    }

    if (empty($erros)) {
        try {
            $pdo = obterConexao();

            $sqlConsulta = '
                SELECT id
                FROM users
                WHERE email = :email
                LIMIT 1
            ';

            $stmtConsulta = $pdo->prepare($sqlConsulta);

            $stmtConsulta->execute([
                ':email' => $email
            ]);

            if ($stmtConsulta->fetch()) {
                $erros[] = 'Este e-mail já está cadastrado.';
            } else {
                /*
                 * O perfil é definido diretamente pelo servidor.
                 * Nenhum campo "perfil" recebido é utilizado.
                 */
                $perfil = 'funcionario';

                $hash = password_hash(
                    $senha,
                    PASSWORD_DEFAULT
                );

                $sqlCadastro = '
                    INSERT INTO users (
                        nome,
                        email,
                        password_hash,
                        perfil
                    ) VALUES (
                        :nome,
                        :email,
                        :password_hash,
                        :perfil
                    )
                ';

                $stmtCadastro = $pdo->prepare($sqlCadastro);

                $stmtCadastro->execute([
                    ':nome' => $nome,
                    ':email' => $email,
                    ':password_hash' => $hash,
                    ':perfil' => $perfil
                ]);

                definirMensagem(
                    'sucesso',
                    'Cadastro realizado. Agora você pode entrar.'
                );

                redirecionar(
                    '/sistema-chamados/auth/login.php'
                );
            }
        } catch (PDOException $erro) {
            /*
             * O erro interno não é apresentado ao usuário.
             * O código 23000 representa violação de integridade,
             * como tentativa de gravar um e-mail duplicado.
             */
            if ($erro->getCode() === '23000') {
                $erros[] = 'Este e-mail já está cadastrado.';
            } else {
                error_log($erro->getMessage());

                $erros[] =
                    'Não foi possível concluir o cadastro.';
            }
        }
    }
}

$tokenCsrf = gerarTokenCsrf();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>Cadastro</title>
</head>
<body>
    <h1>Criar conta</h1>

    <?php if (!empty($erros)): ?>
        <div>
            <strong>Não foi possível realizar o cadastro:</strong>

            <ul>
                <?php foreach ($erros as $erro): ?>
                    <li><?= escapar($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapar($tokenCsrf) ?>"
        >

        <div>
            <label for="nome">Nome</label>

            <input
                type="text"
                id="nome"
                name="nome"
                maxlength="100"
                value="<?= escapar($nome) ?>"
                required
            >
        </div>

        <div>
            <label for="email">E-mail</label>

            <input
                type="email"
                id="email"
                name="email"
                maxlength="150"
                value="<?= escapar($email) ?>"
                required
            >
        </div>

        <div>
            <label for="senha">Senha</label>

            <input
                type="password"
                id="senha"
                name="senha"
                minlength="8"
                maxlength="72"
                required
            >
        </div>

        <div>
            <label for="confirmacao_senha">
                Confirmação da senha
            </label>

            <input
                type="password"
                id="confirmacao_senha"
                name="confirmacao_senha"
                minlength="8"
                maxlength="72"
                required
            >
        </div>

        <button type="submit">Cadastrar</button>
    </form>

    <p>
        Já possui uma conta?

        <a href="/sistema-chamados/auth/login.php">
            Fazer login
        </a>
    </p>
</body>
</html>