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

$erro = null;
$email = '';
$mensagem = obterMensagem();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirTokenCsrf();

    $email = trim((string) ($_POST['email'] ?? ''));
    $senha = (string) ($_POST['senha'] ?? '');

    if (
        $email === ''
        || $senha === ''
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $erro = 'E-mail ou senha inválidos.';
    } else {
        try {
            $pdo = obterConexao();

            $sql = '
                SELECT
                    id,
                    nome,
                    email,
                    password_hash,
                    perfil
                FROM users
                WHERE email = :email
                LIMIT 1
            ';

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':email' => $email
            ]);

            $usuario = $stmt->fetch();

            $credenciaisValidas =
                $usuario
                && password_verify(
                    $senha,
                    $usuario['password_hash']
                );

            if (!$credenciaisValidas) {
                /*
                 * A mensagem não informa se o e-mail existe.
                 * Isso dificulta enumeração de usuários.
                 */
                $erro = 'E-mail ou senha inválidos.';
            } else {
                /*
                 * Impede ataques de fixação de sessão.
                 */
                session_regenerate_id(true);

                $_SESSION['usuario_id'] =
                    (int) $usuario['id'];

                $_SESSION['usuario_nome'] =
                    (string) $usuario['nome'];

                $_SESSION['usuario_email'] =
                    (string) $usuario['email'];

                $_SESSION['usuario_perfil'] =
                    (string) $usuario['perfil'];

                $_SESSION['login_em'] = time();

                /*
                 * Gera um novo token depois da autenticação.
                 */
                unset($_SESSION['csrf_token']);
                gerarTokenCsrf();

                redirecionar(
                    '/sistema-chamados/painel.php'
                );
            }
        } catch (PDOException $erroBanco) {
            error_log($erroBanco->getMessage());

            $erro = 'Não foi possível realizar o login.';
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
    <title>Login</title>
</head>
<body>
    <h1>Entrar</h1>

    <?php if ($mensagem !== null): ?>
        <p>
            <?= escapar($mensagem['texto']) ?>
        </p>
    <?php endif; ?>

    <?php if ($erro !== null): ?>
        <p>
            <?= escapar($erro) ?>
        </p>
    <?php endif; ?>

    <form method="post" action="">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapar($tokenCsrf) ?>"
        >

        <div>
            <label for="email">E-mail</label>

            <input
                type="email"
                id="email"
                name="email"
                maxlength="150"
                value="<?= escapar($email) ?>"
                autocomplete="email"
                required
            >
        </div>

        <div>
            <label for="senha">Senha</label>

            <input
                type="password"
                id="senha"
                name="senha"
                autocomplete="current-password"
                required
            >
        </div>

        <button type="submit">Entrar</button>
    </form>

    <p>
        Ainda não possui uma conta?

        <a href="/sistema-chamados/auth/cadastro.php">
            Criar conta
        </a>
    </p>
</body>
</html>