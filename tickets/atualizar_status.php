<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

exigirAdministrador();
exigirPost();
exigirTokenCsrf();

$id = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
);

$novoStatus = (string) ($_POST['status'] ?? '');
$resposta = trim((string) ($_POST['resposta'] ?? ''));

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Identificador inválido.');
}

if (mb_strlen($resposta) > 5000) {
    http_response_code(400);
    exit('A resposta deve possuir no máximo 5000 caracteres.');
}

$pdo = obterConexao();

$sqlConsulta = '
    SELECT id, status
    FROM tickets
    WHERE id = :id
    LIMIT 1
';

$stmtConsulta = $pdo->prepare($sqlConsulta);

$stmtConsulta->execute([
    ':id' => $id
]);

$chamado = $stmtConsulta->fetch();

if (!$chamado) {
    http_response_code(404);
    exit('Chamado não encontrado.');
}

$transicoesPermitidas = [
    'pendente' => 'em_atendimento',
    'em_atendimento' => 'resolvido',
    'resolvido' => 'resolvido'
];

$statusAtual = $chamado['status'];
$statusEsperado = $transicoesPermitidas[$statusAtual] ?? null;

if (
    $statusEsperado === null
    || $novoStatus !== $statusEsperado
) {
    http_response_code(422);

    exit(
        'A alteração de status não respeita o fluxo permitido.'
    );
}

$sqlAtualizacao = '
    UPDATE tickets
    SET
        status = :status,
        resposta = :resposta
    WHERE id = :id
      AND status = :status_atual
';

$stmtAtualizacao = $pdo->prepare($sqlAtualizacao);

$stmtAtualizacao->execute([
    ':status' => $novoStatus,
    ':resposta' => $resposta !== '' ? $resposta : null,
    ':id' => $id,
    ':status_atual' => $statusAtual
]);

if ($stmtAtualizacao->rowCount() < 1) {
    http_response_code(409);

    exit(
        'O chamado foi modificado antes da conclusão da operação.'
    );
}

definirMensagem(
    'sucesso',
    'Atendimento atualizado com sucesso.'
);

redirecionar(
    '/projeto/tickets/visualizar.php?id=' . $id
);