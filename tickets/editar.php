<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

exigirLogin();

if (usuarioEhAdministrador()) {
    http_response_code(403);
    exit('A edição é exclusiva do funcionário proprietário.');
}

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

$sqlConsulta = '
    SELECT
        id,
        titulo,
        descricao,
        categoria,
        prioridade,
        status
    FROM tickets
    WHERE id = :id
      AND user_id = :user_id
      AND status = "pendente"
    LIMIT 1
';

$stmtConsulta = $pdo->prepare($sqlConsulta);

$stmtConsulta->execute([
    ':id' => $id,
    ':user_id' => usuarioId()
]);

$chamado = $stmtConsulta->fetch();

if (!$chamado) {
    http_response_code(403);

    exit(
        'Chamado não encontrado, não pertence ao usuário '
        . 'ou não está pendente.'
    );
}

$erros = [];
$titulo = $chamado['titulo'];
$descricao = $chamado['descricao'];
$categoria = $chamado['categoria'];
$prioridade = $chamado['prioridade'];

$categoriasPermitidas = [
    'hardware',
    'software',
    'rede',
    'outros'
];

$prioridadesPermitidas = [
    'baixa',
    'media',
    'alta'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigirTokenCsrf();

    $titulo = trim((string) ($_POST['titulo'] ?? ''));
    $descricao = trim((string) ($_POST['descricao'] ?? ''));
    $categoria = (string) ($_POST['categoria'] ?? '');
    $prioridade = (string) ($_POST['prioridade'] ?? '');

    if ($titulo === '' || mb_strlen($titulo) > 150) {
        $erros[] = 'Informe um título válido de até 150 caracteres.';
    }

    if ($descricao === '' || mb_strlen($descricao) > 5000) {
        $erros[] = 'Informe uma descrição válida de até 5000 caracteres.';
    }

    if (!in_array($categoria, $categoriasPermitidas, true)) {
        $erros[] = 'Categoria inválida.';
    }

    if (!in_array($prioridade, $prioridadesPermitidas, true)) {
        $erros[] = 'Prioridade inválida.';
    }

    if (empty($erros)) {
        $sqlAtualizacao = '
            UPDATE tickets
            SET
                titulo = :titulo,
                descricao = :descricao,
                categoria = :categoria,
                prioridade = :prioridade
            WHERE id = :id
              AND user_id = :user_id
              AND status = "pendente"
        ';

        $stmtAtualizacao = $pdo->prepare($sqlAtualizacao);

        $stmtAtualizacao->execute([
            ':titulo' => $titulo,
            ':descricao' => $descricao,
            ':categoria' => $categoria,
            ':prioridade' => $prioridade,
            ':id' => $id,
            ':user_id' => usuarioId()
        ]);

        if ($stmtAtualizacao->rowCount() < 1) {
            http_response_code(403);

            exit(
                'O chamado não pode mais ser editado.'
            );
        }

        definirMensagem(
            'sucesso',
            'Chamado atualizado com sucesso.'
        );

        redirecionar('/projeto/painel.php');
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

    <title>Editar chamado</title>
</head>
<body>
    <h1>Editar chamado</h1>

    <p>
        <a href="/projeto/painel.php">
            Voltar ao painel
        </a>
    </p>

    <?php if (!empty($erros)): ?>
        <ul>
            <?php foreach ($erros as $erro): ?>
                <li><?= escapar($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapar($tokenCsrf) ?>"
        >

        <div>
            <label for="titulo">Título</label>

            <input
                type="text"
                id="titulo"
                name="titulo"
                maxlength="150"
                value="<?= escapar($titulo) ?>"
                required
            >
        </div>

        <div>
            <label for="descricao">Descrição</label>

            <textarea
                id="descricao"
                name="descricao"
                maxlength="5000"
                required
            ><?= escapar($descricao) ?></textarea>
        </div>

        <div>
            <label for="categoria">Categoria</label>

            <select
                id="categoria"
                name="categoria"
                required
            >
                <?php foreach ($categoriasPermitidas as $opcao): ?>
                    <option
                        value="<?= escapar($opcao) ?>"
                        <?= $categoria === $opcao ? 'selected' : '' ?>
                    >
                        <?= escapar(ucfirst($opcao)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="prioridade">Prioridade</label>

            <select
                id="prioridade"
                name="prioridade"
                required
            >
                <?php foreach ($prioridadesPermitidas as $opcao): ?>
                    <option
                        value="<?= escapar($opcao) ?>"
                        <?= $prioridade === $opcao ? 'selected' : '' ?>
                    >
                        <?= escapar(ucfirst($opcao)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit">
            Salvar alterações
        </button>
    </form>
</body>
</html>