<?php

declare(strict_types=1);

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/auth.php';

exigirLogin();

$pdo = obterConexao();
$administrador = usuarioEhAdministrador();
$usuarioId = usuarioId();

if ($administrador) {
    $sqlContadores = '
        SELECT
            SUM(status = "pendente") AS pendentes,
            SUM(status = "em_atendimento") AS em_atendimento,
            SUM(status = "resolvido") AS resolvidos
        FROM tickets
    ';

    $stmtContadores = $pdo->query($sqlContadores);

    $sqlChamados = '
        SELECT
            tickets.id,
            tickets.titulo,
            tickets.categoria,
            tickets.prioridade,
            tickets.status,
            tickets.created_at,
            users.nome AS autor
        FROM tickets
        INNER JOIN users
            ON users.id = tickets.user_id
        ORDER BY tickets.created_at DESC
    ';

    $stmtChamados = $pdo->query($sqlChamados);
} else {
    $sqlContadores = '
        SELECT
            SUM(status = "pendente") AS pendentes,
            SUM(status = "em_atendimento") AS em_atendimento,
            SUM(status = "resolvido") AS resolvidos
        FROM tickets
        WHERE user_id = :user_id
    ';

    $stmtContadores = $pdo->prepare($sqlContadores);

    $stmtContadores->execute([
        ':user_id' => $usuarioId
    ]);

    $sqlChamados = '
        SELECT
            id,
            titulo,
            categoria,
            prioridade,
            status,
            created_at
        FROM tickets
        WHERE user_id = :user_id
        ORDER BY created_at DESC
    ';

    $stmtChamados = $pdo->prepare($sqlChamados);

    $stmtChamados->execute([
        ':user_id' => $usuarioId
    ]);
}

$contadores = $stmtContadores->fetch();
$chamados = $stmtChamados->fetchAll();

$pendentes = (int) ($contadores['pendentes'] ?? 0);
$emAtendimento = (int) ($contadores['em_atendimento'] ?? 0);
$resolvidos = (int) ($contadores['resolvidos'] ?? 0);

$mensagem = obterMensagem();
$tokenCsrf = gerarTokenCsrf();

function nomeStatus(string $status): string
{
    return match ($status) {
        'pendente' => 'Pendente',
        'em_atendimento' => 'Em atendimento',
        'resolvido' => 'Resolvido',
        default => 'Desconhecido'
    };
}

function nomePrioridade(string $prioridade): string
{
    return match ($prioridade) {
        'baixa' => 'Baixa',
        'media' => 'Média',
        'alta' => 'Alta',
        default => 'Desconhecida'
    };
}

function nomeCategoria(string $categoria): string
{
    return match ($categoria) {
        'hardware' => 'Hardware',
        'software' => 'Software',
        'rede' => 'Rede',
        'outros' => 'Outros',
        default => 'Desconhecida'
    };
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Painel de chamados</title>
</head>
<body>
    <header>
        <h1>Sistema de chamados</h1>

        <p>
            Usuário:
            <strong>
                <?= escapar($_SESSION['usuario_nome']) ?>
            </strong>
        </p>

        <p>
            Perfil:
            <strong>
                <?= escapar($_SESSION['usuario_perfil']) ?>
            </strong>
        </p>

        <form
            method="post"
            action="/projeto/auth/logout.php"
        >
            <input
                type="hidden"
                name="csrf_token"
                value="<?= escapar($tokenCsrf) ?>"
            >

            <button type="submit">Sair</button>
        </form>
    </header>

    <main>
        <?php if ($mensagem !== null): ?>
            <p>
                <?= escapar($mensagem['texto']) ?>
            </p>
        <?php endif; ?>

        <section>
            <h2>Indicadores</h2>

            <div>
                <h3>Pendentes</h3>
                <strong><?= $pendentes ?></strong>
            </div>

            <div>
                <h3>Em atendimento</h3>
                <strong><?= $emAtendimento ?></strong>
            </div>

            <div>
                <h3>Resolvidos</h3>
                <strong><?= $resolvidos ?></strong>
            </div>
        </section>

        <section>
            <h2>Chamados</h2>

            <?php if (!$administrador): ?>
                <p>
                    <a href="/projeto/tickets/criar.php">
                        Abrir novo chamado
                    </a>
                </p>
            <?php endif; ?>

            <?php if (empty($chamados)): ?>
                <p>Nenhum chamado encontrado.</p>
            <?php else: ?>
                <table border="1">
                    <thead>
                        <tr>
                            <th>ID</th>

                            <?php if ($administrador): ?>
                                <th>Autor</th>
                            <?php endif; ?>

                            <th>Chamado</th>
                            <th>Categoria</th>
                            <th>Prioridade</th>
                            <th>Status</th>
                            <th>Data</th>
                            <th>Ações</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($chamados as $chamado): ?>
                            <tr>
                                <td>
                                    <?= (int) $chamado['id'] ?>
                                </td>

                                <?php if ($administrador): ?>
                                    <td>
                                        <?= escapar($chamado['autor']) ?>
                                    </td>
                                <?php endif; ?>

                                <td>
                                    <?= escapar($chamado['titulo']) ?>
                                </td>

                                <td>
                                    <?= escapar(
                                        nomeCategoria(
                                            $chamado['categoria']
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= escapar(
                                        nomePrioridade(
                                            $chamado['prioridade']
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= escapar(
                                        nomeStatus(
                                            $chamado['status']
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= escapar($chamado['created_at']) ?>
                                </td>

                                <td>
                                    <a
                                        href="/projeto/tickets/visualizar.php?id=<?= (int) $chamado['id'] ?>"
                                    >
                                        Visualizar
                                    </a>

                                    <?php if (
                                        !$administrador
                                        && $chamado['status'] === 'pendente'
                                    ): ?>
                                        <a
                                            href="/projeto/tickets/editar.php?id=<?= (int) $chamado['id'] ?>"
                                        >
                                            Editar
                                        </a>
                                    <?php endif; ?>

                                    <form
                                        method="post"
                                        action="/projeto/tickets/excluir.php"
                                        style="display:inline"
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
                                            Excluir
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>