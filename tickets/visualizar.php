<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

exigirLogin();

$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Identificador inválido.');
}

$pdo = obterConexao();
$administrador = usuarioEhAdministrador();

if ($administrador) {
    $sql = '
        SELECT
            tickets.*,
            users.nome AS autor,
            users.email AS autor_email
        FROM tickets
        INNER JOIN users
            ON users.id = tickets.user_id
        WHERE tickets.id = :id
        LIMIT 1
    ';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':id' => $id
    ]);
} else {
    $sql = '
        SELECT
            tickets.*,
            users.nome AS autor,
            users.email AS autor_email
        FROM tickets
        INNER JOIN users
            ON users.id = tickets.user_id
        WHERE tickets.id = :id
          AND tickets.user_id = :user_id
        LIMIT 1
    ';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':id' => $id,
        ':user_id' => usuarioId()
    ]);
}

$chamado = $stmt->fetch();

if (!$chamado) {
    http_response_code(404);
    exit('Chamado não encontrado ou acesso negado.');
}

$tokenCsrf = gerarTokenCsrf();

$statusPermitido = match ($chamado['status']) {
    'pendente' => 'em_atendimento',
    'em_atendimento' => 'resolvido',
    default => null
};

$nomeStatusSeguinte = match ($statusPermitido) {
    'em_atendimento' => 'Em atendimento',
    'resolvido' => 'Resolvido',
    default => null
};
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Visualizar chamado</title>
</head>
<body>
    <h1><?= escapar($chamado['titulo']) ?></h1>

    <p>
        <a href="/projeto/painel.php">
            Voltar ao painel
        </a>
    </p>

    <dl>
        <dt>ID</dt>
        <dd><?= (int) $chamado['id'] ?></dd>

        <dt>Autor</dt>
        <dd><?= escapar($chamado['autor']) ?></dd>

        <dt>E-mail</dt>
        <dd><?= escapar($chamado['autor_email']) ?></dd>

        <dt>Descrição</dt>
        <dd><?= nl2br(escapar($chamado['descricao'])) ?></dd>

        <dt>Categoria</dt>
        <dd><?= escapar($chamado['categoria']) ?></dd>

        <dt>Prioridade</dt>
        <dd><?= escapar($chamado['prioridade']) ?></dd>

        <dt>Status</dt>
        <dd><?= escapar($chamado['status']) ?></dd>

        <dt>Resposta do administrador</dt>
        <dd>
            <?php if ($chamado['resposta'] !== null): ?>
                <?= nl2br(escapar($chamado['resposta'])) ?>
            <?php else: ?>
                Ainda não existe resposta.
            <?php endif; ?>
        </dd>

        <dt>Aberto em</dt>
        <dd><?= escapar($chamado['created_at']) ?></dd>

        <dt>Atualizado em</dt>
        <dd><?= escapar($chamado['updated_at']) ?></dd>
    </dl>

    <?php if (
        !$administrador
        && $chamado['status'] === 'pendente'
    ): ?>
        <p>
            <a
                href="/projeto/tickets/editar.php?id=<?= (int) $chamado['id'] ?>"
            >
                Editar chamado
            </a>
        </p>
    <?php endif; ?>

    <?php if ($administrador): ?>
        <section>
            <h2>Atendimento administrativo</h2>

            <form
                method="post"
                action="/projeto/tickets/atualizar_status.php"
            >
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= escapar($tokenCsrf) ?>"
                >

                <input
                    type="hidden"
                    name="id"
                    value="<?= (int) $chamado['id'] ?>"
                >

                <div>
                    <label for="resposta">
                        Resposta do administrador
                    </label>

                    <textarea
                        id="resposta"
                        name="resposta"
                        maxlength="5000"
                    ><?= escapar($chamado['resposta']) ?></textarea>
                </div>

                <?php if ($statusPermitido !== null): ?>
                    <input
                        type="hidden"
                        name="status"
                        value="<?= escapar($statusPermitido) ?>"
                    >

                    <button type="submit">
                        Salvar resposta e avançar para
                        <?= escapar($nomeStatusSeguinte) ?>
                    </button>
                <?php else: ?>
                    <input
                        type="hidden"
                        name="status"
                        value="resolvido"
                    >

                    <button type="submit">
                        Salvar resposta
                    </button>
                <?php endif; ?>
            </form>
        </section>
    <?php endif; ?>

    <form
        method="post"
        action="/projeto/tickets/excluir.php"
    >
        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapar($tokenCsrf) ?>"
        >

        <input
            type="hidden"
            name="id"
            value="<?= (int) $chamado['id'] ?>"
        >

        <button type="submit">
            Excluir chamado
        </button>
    </form>
</body>
</html>