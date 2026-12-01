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
    exit('Administradores não podem abrir chamados.');
}

$erros = [];
$titulo = '';
$descricao = '';
$categoria = '';
$prioridade = '';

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

    if ($titulo === '') {
        $erros[] = 'O título é obrigatório.';
    } elseif (mb_strlen($titulo) > 150) {
        $erros[] = 'O título deve possuir no máximo 150 caracteres.';
    }

    if ($descricao === '') {
        $erros[] = 'A descrição é obrigatória.';
    } elseif (mb_strlen($descricao) > 5000) {
        $erros[] = 'A descrição deve possuir no máximo 5000 caracteres.';
    }

    if (!in_array($categoria, $categoriasPermitidas, true)) {
        $erros[] = 'Categoria inválida.';
    }

    if (!in_array($prioridade, $prioridadesPermitidas, true)) {
        $erros[] = 'Prioridade inválida.';
    }

    if (empty($erros)) {
        try {
            $pdo = obterConexao();

            $sql = '
                INSERT INTO tickets (
                    user_id,
                    titulo,
                    descricao,
                    categoria,
                    prioridade,
                    status
                ) VALUES (
                    :user_id,
                    :titulo,
                    :descricao,
                    :categoria,
                    :prioridade,
                    "pendente"
                )
            ';

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':user_id' => usuarioId(),
                ':titulo' => $titulo,
                ':descricao' => $descricao,
                ':categoria' => $categoria,
                ':prioridade' => $prioridade
            ]);

            definirMensagem(
                'sucesso',
                'Chamado aberto com sucesso.'
            );

            redirecionar('/projeto/painel.php');
        } catch (PDOException $erro) {
            error_log($erro->getMessage());

            $erros[] = 'Não foi possível abrir o chamado.';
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

    <title>Abrir chamado</title>
</head>
<body>
    <h1>Abrir chamado</h1>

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
                <option value="">Selecione</option>

                <option
                    value="hardware"
                    <?= $categoria === 'hardware' ? 'selected' : '' ?>
                >
                    Hardware
                </option>

                <option
                    value="software"
                    <?= $categoria === 'software' ? 'selected' : '' ?>
                >
                    Software
                </option>

                <option
                    value="rede"
                    <?= $categoria === 'rede' ? 'selected' : '' ?>
                >
                    Rede
                </option>

                <option
                    value="outros"
                    <?= $categoria === 'outros' ? 'selected' : '' ?>
                >
                    Outros
                </option>
            </select>
        </div>

        <div>
            <label for="prioridade">Prioridade</label>

            <select
                id="prioridade"
                name="prioridade"
                required
            >
                <option value="">Selecione</option>

                <option
                    value="baixa"
                    <?= $prioridade === 'baixa' ? 'selected' : '' ?>
                >
                    Baixa
                </option>

                <option
                    value="media"
                    <?= $prioridade === 'media' ? 'selected' : '' ?>
                >
                    Média
                </option>

                <option
                    value="alta"
                    <?= $prioridade === 'alta' ? 'selected' : '' ?>
                >
                    Alta
                </option>
            </select>
        </div>

        <button type="submit">
            Abrir chamado
        </button>
    </form>
</body>
</html>